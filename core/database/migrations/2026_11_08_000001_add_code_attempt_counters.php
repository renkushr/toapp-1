<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wrong-guess counters for 6-digit codes (password recovery and Check Insure
 * email verification), so a code is burned after a few failed attempts.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('password_resets') && !Schema::hasColumn('password_resets', 'attempts')) {
            Schema::table('password_resets', function (Blueprint $table) {
                $table->unsignedTinyInteger('attempts')->default(0);
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'ver_code_attempts')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedTinyInteger('ver_code_attempts')->default(0)->after('ver_code_send_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('password_resets', 'attempts')) {
            Schema::table('password_resets', fn (Blueprint $table) => $table->dropColumn('attempts'));
        }

        if (Schema::hasColumn('users', 'ver_code_attempts')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('ver_code_attempts'));
        }
    }
};
