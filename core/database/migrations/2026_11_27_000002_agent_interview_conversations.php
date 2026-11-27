<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agent_conversations')) {
            return;
        }

        Schema::table('agent_conversations', function (Blueprint $table) {
            if (!Schema::hasColumn('agent_conversations', 'type')) {
                $table->string('type', 30)->default('client')->after('id')->index();
            }
            if (!Schema::hasColumn('agent_conversations', 'applicant_id')) {
                $table->unsignedBigInteger('applicant_id')->nullable()->after('user_id')->index();
            }
        });

        // Drop FK on agent_id so interview threads can omit an agent.
        $this->dropForeignIfExists('agent_conversations', 'agent_conversations_agent_id_foreign');

        try {
            Schema::table('agent_conversations', function (Blueprint $table) {
                $table->unsignedBigInteger('agent_id')->nullable()->change();
                $table->unsignedBigInteger('user_id')->nullable()->change();
            });
        } catch (\Throwable $e) {
            // Ignore if doctrine/dbal unavailable.
        }

        Schema::table('agent_conversations', function (Blueprint $table) {
            $table->foreign('agent_id')->references('id')->on('agents')->nullOnDelete();
        });

        if (Schema::hasTable('agent_applicants') && Schema::hasColumn('agent_conversations', 'applicant_id')) {
            $this->dropForeignIfExists('agent_conversations', 'agent_conversations_applicant_id_foreign');
            Schema::table('agent_conversations', function (Blueprint $table) {
                $table->foreign('applicant_id')->references('id')->on('agent_applicants')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive rollback omitted for safety on production data.
    }

    private function dropForeignIfExists(string $table, string $foreign): void
    {
        try {
            Schema::table($table, function (Blueprint $blueprint) use ($foreign) {
                $blueprint->dropForeign($foreign);
            });
        } catch (\Throwable $e) {
            try {
                DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$foreign}`");
            } catch (\Throwable $e2) {
                // already gone
            }
        }
    }
};
