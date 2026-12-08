<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('general_settings') || Schema::hasColumn('general_settings', 'line_notify_config')) {
            return;
        }

        Schema::table('general_settings', function (Blueprint $table) {
            $table->text('line_notify_config')->nullable();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('general_settings') || !Schema::hasColumn('general_settings', 'line_notify_config')) {
            return;
        }

        Schema::table('general_settings', function (Blueprint $table) {
            $table->dropColumn('line_notify_config');
        });
    }
};
