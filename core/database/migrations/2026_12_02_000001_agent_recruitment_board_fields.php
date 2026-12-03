<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agent_applications')) {
            Schema::table('agent_applications', function (Blueprint $table) {
                if (!Schema::hasColumn('agent_applications', 'primary_license_state_id')) {
                    $table->foreignId('primary_license_state_id')
                        ->nullable()
                        ->after('license_expiry')
                        ->constrained('agent_license_states')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('agent_applications', 'zoom_link')) {
                    $table->string('zoom_link', 500)->nullable()->after('interview_at');
                }
                if (!Schema::hasColumn('agent_applications', 'interview_declined_at')) {
                    $table->timestamp('interview_declined_at')->nullable()->after('interview_confirmed_at');
                }
            });

            // Backfill primary state from first related license state.
            $rows = DB::table('agent_application_license_state')
                ->select('application_id', DB::raw('MIN(id) as first_id'))
                ->groupBy('application_id')
                ->get();

            foreach ($rows as $row) {
                $stateId = DB::table('agent_application_license_state')
                    ->where('id', $row->first_id)
                    ->value('license_state_id');
                if ($stateId) {
                    DB::table('agent_applications')
                        ->where('id', $row->application_id)
                        ->whereNull('primary_license_state_id')
                        ->update(['primary_license_state_id' => $stateId]);
                }
            }
        }

        if (Schema::hasTable('agents') && !Schema::hasColumn('agents', 'must_change_password')) {
            Schema::table('agents', function (Blueprint $table) {
                $table->boolean('must_change_password')->default(false)->after('password');
            });
        }

        if (!Schema::hasTable('agent_password_reset_requests')) {
            Schema::create('agent_password_reset_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
                $table->string('status', 20)->default('pending')->index(); // pending|sent|cancelled
                $table->timestamp('requested_at')->useCurrent();
                $table->timestamp('processed_at')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('admins')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_password_reset_requests');

        if (Schema::hasTable('agents') && Schema::hasColumn('agents', 'must_change_password')) {
            Schema::table('agents', function (Blueprint $table) {
                $table->dropColumn('must_change_password');
            });
        }

        if (Schema::hasTable('agent_applications')) {
            Schema::table('agent_applications', function (Blueprint $table) {
                if (Schema::hasColumn('agent_applications', 'interview_declined_at')) {
                    $table->dropColumn('interview_declined_at');
                }
                if (Schema::hasColumn('agent_applications', 'zoom_link')) {
                    $table->dropColumn('zoom_link');
                }
                if (Schema::hasColumn('agent_applications', 'primary_license_state_id')) {
                    $table->dropConstrainedForeignId('primary_license_state_id');
                }
            });
        }
    }
};
