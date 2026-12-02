<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('general_settings')) {
            return;
        }

        Schema::table('general_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('general_settings', 'agent_email_from')) {
                $table->string('agent_email_from', 120)->nullable()->after('email_from_name');
            }
            if (!Schema::hasColumn('general_settings', 'agent_email_from_name')) {
                $table->string('agent_email_from_name', 255)->nullable()->after('agent_email_from');
            }
        });

        DB::table('general_settings')->whereNull('agent_email_from')->update([
            'agent_email_from' => 'agents@to-app.com',
            'agent_email_from_name' => 'To-App Agent',
        ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('general_settings')) {
            return;
        }

        Schema::table('general_settings', function (Blueprint $table) {
            if (Schema::hasColumn('general_settings', 'agent_email_from_name')) {
                $table->dropColumn('agent_email_from_name');
            }
            if (Schema::hasColumn('general_settings', 'agent_email_from')) {
                $table->dropColumn('agent_email_from');
            }
        });
    }
};
