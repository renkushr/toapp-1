<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agent_license_states')) {
            Schema::create('agent_license_states', function (Blueprint $table) {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 120);
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('agent_languages')) {
            Schema::create('agent_languages', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 120);
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('agent_applicants')) {
            Schema::create('agent_applicants', function (Blueprint $table) {
                $table->id();
                $table->string('email', 255)->unique();
                $table->string('password');
                $table->string('status', 30)->default('pending_interview')->index();
                $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('agent_applications')) {
            Schema::create('agent_applications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('applicant_id')->constrained('agent_applicants')->cascadeOnDelete();
                $table->string('first_name', 120);
                $table->string('middle_name', 120)->nullable();
                $table->string('last_name', 120);
                $table->date('date_of_birth');
                $table->string('license_number', 80);
                $table->date('license_expiry');
                $table->string('phone', 40);
                $table->text('address');
                $table->string('status', 30)->default('pending')->index();
                $table->text('rejection_reason')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('agent_application_license_state')) {
            Schema::create('agent_application_license_state', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('agent_applications')->cascadeOnDelete();
                $table->foreignId('license_state_id')->constrained('agent_license_states')->cascadeOnDelete();
                $table->unique(['application_id', 'license_state_id'], 'agent_app_state_unique');
            });
        }

        if (!Schema::hasTable('agent_application_language')) {
            Schema::create('agent_application_language', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('agent_applications')->cascadeOnDelete();
                $table->foreignId('language_id')->constrained('agent_languages')->cascadeOnDelete();
                $table->unique(['application_id', 'language_id'], 'agent_app_lang_unique');
            });
        }

        if (!Schema::hasTable('agent_application_files')) {
            Schema::create('agent_application_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('agent_applications')->cascadeOnDelete();
                $table->string('original_name', 255);
                $table->string('file', 255);
                $table->string('mime', 120)->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('agent_conversations')) {
            Schema::table('agent_conversations', function (Blueprint $table) {
                if (!Schema::hasColumn('agent_conversations', 'type')) {
                    $table->string('type', 30)->default('client')->after('id')->index();
                }
                if (!Schema::hasColumn('agent_conversations', 'applicant_id')) {
                    $table->unsignedBigInteger('applicant_id')->nullable()->after('user_id')->index();
                }
            });

            // Interview threads use applicant_id instead of user_id.
            try {
                Schema::table('agent_conversations', function (Blueprint $table) {
                    $table->unsignedBigInteger('user_id')->nullable()->change();
                });
            } catch (\Throwable $e) {
                // doctrine/dbal may be unavailable; leave as-is for client chats.
            }

            if (Schema::hasColumn('agent_conversations', 'applicant_id')) {
                Schema::table('agent_conversations', function (Blueprint $table) {
                    $table->foreign('applicant_id')->references('id')->on('agent_applicants')->nullOnDelete();
                });
            }
        }

        $this->seedCatalog();
    }

    public function down(): void
    {
        if (Schema::hasTable('agent_conversations')) {
            Schema::table('agent_conversations', function (Blueprint $table) {
                if (Schema::hasColumn('agent_conversations', 'applicant_id')) {
                    $table->dropConstrainedForeignId('applicant_id');
                }
                if (Schema::hasColumn('agent_conversations', 'type')) {
                    $table->dropColumn('type');
                }
            });
        }

        Schema::dropIfExists('agent_application_files');
        Schema::dropIfExists('agent_application_language');
        Schema::dropIfExists('agent_application_license_state');
        Schema::dropIfExists('agent_applications');
        Schema::dropIfExists('agent_applicants');
        Schema::dropIfExists('agent_languages');
        Schema::dropIfExists('agent_license_states');
    }

    private function seedCatalog(): void
    {
        $now = now();

        $states = [
            ['AL', 'Alabama'], ['AK', 'Alaska'], ['AZ', 'Arizona'], ['AR', 'Arkansas'], ['CA', 'California'],
            ['CO', 'Colorado'], ['CT', 'Connecticut'], ['DE', 'Delaware'], ['FL', 'Florida'], ['GA', 'Georgia'],
            ['HI', 'Hawaii'], ['ID', 'Idaho'], ['IL', 'Illinois'], ['IN', 'Indiana'], ['IA', 'Iowa'],
            ['KS', 'Kansas'], ['KY', 'Kentucky'], ['LA', 'Louisiana'], ['ME', 'Maine'], ['MD', 'Maryland'],
            ['MA', 'Massachusetts'], ['MI', 'Michigan'], ['MN', 'Minnesota'], ['MS', 'Mississippi'], ['MO', 'Missouri'],
            ['MT', 'Montana'], ['NE', 'Nebraska'], ['NV', 'Nevada'], ['NH', 'New Hampshire'], ['NJ', 'New Jersey'],
            ['NM', 'New Mexico'], ['NY', 'New York'], ['NC', 'North Carolina'], ['ND', 'North Dakota'], ['OH', 'Ohio'],
            ['OK', 'Oklahoma'], ['OR', 'Oregon'], ['PA', 'Pennsylvania'], ['RI', 'Rhode Island'], ['SC', 'South Carolina'],
            ['SD', 'South Dakota'], ['TN', 'Tennessee'], ['TX', 'Texas'], ['UT', 'Utah'], ['VT', 'Vermont'],
            ['VA', 'Virginia'], ['WA', 'Washington'], ['WV', 'West Virginia'], ['WI', 'Wisconsin'], ['WY', 'Wyoming'],
            ['DC', 'District of Columbia'],
        ];

        foreach ($states as $i => [$code, $name]) {
            DB::table('agent_license_states')->updateOrInsert(
                ['code' => $code],
                ['name' => $name, 'is_active' => true, 'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $languages = [
            ['en', 'English'],
            ['es', 'Spanish'],
            ['th', 'Thai'],
            ['zh', 'Chinese'],
            ['vi', 'Vietnamese'],
            ['ko', 'Korean'],
            ['tl', 'Tagalog'],
            ['fr', 'French'],
            ['pt', 'Portuguese'],
            ['ar', 'Arabic'],
            ['hi', 'Hindi'],
            ['ja', 'Japanese'],
        ];

        foreach ($languages as $i => [$code, $name]) {
            DB::table('agent_languages')->updateOrInsert(
                ['code' => $code],
                ['name' => $name, 'is_active' => true, 'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }
};
