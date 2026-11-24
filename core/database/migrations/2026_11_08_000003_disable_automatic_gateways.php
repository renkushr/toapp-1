<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payments happen outside the system: switch off every automatic payment
 * gateway (code < 1000). Manual methods (code >= 1000, admin-approved) stay.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gateways')) {
            DB::table('gateways')->where('code', '<', 1000)->update(['status' => 0]);
        }

    }

    public function down(): void
    {
        // Not reversed automatically; re-enable a gateway by hand if ever needed.
    }
};
