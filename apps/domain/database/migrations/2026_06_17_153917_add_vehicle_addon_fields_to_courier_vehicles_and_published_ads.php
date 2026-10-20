<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('courier_vehicles', function (Blueprint $table) {
            $table->json('vehicle_addons')->default('[]')->after('vehicle_accessories');
        });

        Schema::table('published_ads', function (Blueprint $table) {
            $table->json('required_vehicle_addons')->default('[]')->after('allowed_vehicle_types');
        });

        DB::table('courier_vehicles')
            ->where('has_trailer', true)
            ->update(['vehicle_addons' => json_encode(['trailer'])]);

        Schema::table('courier_vehicles', function (Blueprint $table) {
            $table->dropColumn('has_trailer');
        });

        DB::table('marketplace_vehicle_types')
            ->where('slug', 'large_commercial')
            ->update([
                'is_active' => false,
                'is_advertiser_visible' => false,
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courier_vehicles', function (Blueprint $table) {
            $table->boolean('has_trailer')->default(false)->after('vehicle_accessories');
        });

        DB::table('courier_vehicles')
            ->whereJsonContains('vehicle_addons', 'trailer')
            ->update(['has_trailer' => true]);

        Schema::table('courier_vehicles', function (Blueprint $table) {
            $table->dropColumn('vehicle_addons');
        });

        Schema::table('published_ads', function (Blueprint $table) {
            $table->dropColumn('required_vehicle_addons');
        });

        DB::table('marketplace_vehicle_types')
            ->where('slug', 'large_commercial')
            ->update([
                'is_active' => true,
                'is_advertiser_visible' => false,
                'updated_at' => now(),
            ]);
    }
};
