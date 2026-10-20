<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('marketplace_vehicle_types')
            ->where('slug', 'large_commercial')
            ->update([
                'is_active' => true,
                'is_advertiser_visible' => true,
            ]);
    }

    public function down(): void
    {
        DB::table('marketplace_vehicle_types')
            ->where('slug', 'large_commercial')
            ->update([
                'is_advertiser_visible' => false,
            ]);
    }
};
