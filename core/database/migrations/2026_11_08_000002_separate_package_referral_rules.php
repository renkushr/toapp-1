<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Referral bonuses are paid only on approved package purchases.
 *
 * - Package purchases used to fall back to deposit_commission rules when no
 *   package_commission rules existed. Copy those rules once into explicit
 *   package_commission rules (same plan, level, percent and status) so current
 *   payouts do not silently change; admins edit them under Referrals.
 * - Disable the old deposit_commission rules; they are no longer read.
 * - Set general_settings.deposit_commission to 0 (no bonus on deposits).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('referrals')) {
            $hasPackageRules = DB::table('referrals')->where('commission_type', 'package_commission')->exists();

            if (!$hasPackageRules) {
                $now = now();
                $depositRules = DB::table('referrals')->where('commission_type', 'deposit_commission')->get();

                foreach ($depositRules as $rule) {
                    DB::table('referrals')->insert([
                        'commission_type' => 'package_commission',
                        'plan_id' => $rule->plan_id,
                        'level' => $rule->level,
                        'percent' => $rule->percent,
                        'status' => $rule->status,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            DB::table('referrals')->where('commission_type', 'deposit_commission')->update(['status' => 0]);
        }

        if (Schema::hasTable('general_settings') && Schema::hasColumn('general_settings', 'deposit_commission')) {
            DB::table('general_settings')->update(['deposit_commission' => 0]);
        }
    }

    public function down(): void
    {
        // Data migration: not reversed automatically. Re-enable deposit rules
        // and the deposit fee by hand if ever needed.
    }
};
