<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agent_applications')) {
            return;
        }

        Schema::table('agent_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('agent_applications', 'view_token')) {
                $table->string('view_token', 64)->nullable()->unique()->after('status');
            }
            if (!Schema::hasColumn('agent_applications', 'interview_confirm_token')) {
                $table->string('interview_confirm_token', 64)->nullable()->unique()->after('view_token');
            }
            if (!Schema::hasColumn('agent_applications', 'information_confirmed_at')) {
                $table->timestamp('information_confirmed_at')->nullable()->after('interview_confirm_token');
            }
            if (!Schema::hasColumn('agent_applications', 'interview_at')) {
                $table->timestamp('interview_at')->nullable()->after('information_confirmed_at');
            }
            if (!Schema::hasColumn('agent_applications', 'interview_sent_at')) {
                $table->timestamp('interview_sent_at')->nullable()->after('interview_at');
            }
            if (!Schema::hasColumn('agent_applications', 'interview_confirmed_at')) {
                $table->timestamp('interview_confirmed_at')->nullable()->after('interview_sent_at');
            }
        });

        // Map legacy statuses into the new flow vocabulary.
        DB::table('agent_applications')->where('status', 'pending')->update(['status' => 'registered']);
        DB::table('agent_applications')->where('status', 'interviewing')->update(['status' => 'interview_confirmation']);

        $missingTokens = DB::table('agent_applications')->whereNull('view_token')->pluck('id');
        foreach ($missingTokens as $id) {
            DB::table('agent_applications')->where('id', $id)->update([
                'view_token' => Str::lower((string) Str::ulid()),
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('agent_applications')) {
            return;
        }

        DB::table('agent_applications')->where('status', 'registered')->update(['status' => 'pending']);
        DB::table('agent_applications')->whereIn('status', [
            'confirm_information',
            'interview_confirmation',
            'interview_confirmed',
            'unconfirmed',
        ])->update(['status' => 'interviewing']);

        Schema::table('agent_applications', function (Blueprint $table) {
            foreach ([
                'view_token',
                'interview_confirm_token',
                'information_confirmed_at',
                'interview_at',
                'interview_sent_at',
                'interview_confirmed_at',
            ] as $column) {
                if (Schema::hasColumn('agent_applications', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
