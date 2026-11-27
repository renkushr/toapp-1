<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agent_applications')) {
            return;
        }

        DB::statement('ALTER TABLE agent_applications MODIFY license_number VARCHAR(500) NOT NULL');
    }

    public function down(): void
    {
        if (!Schema::hasTable('agent_applications')) {
            return;
        }

        DB::statement('ALTER TABLE agent_applications MODIFY license_number VARCHAR(80) NOT NULL');
    }
};
