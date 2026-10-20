<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('published_ads', function (Blueprint $table) {
            $table->boolean('is_fragile')
                ->default(false)
                ->after('total_pickup_weight_kg');
        });

        Schema::table('published_ad_pickup_locations', function (Blueprint $table) {
            $table->time('window_start_time')->nullable()->after('address_line');
            $table->time('window_end_time')->nullable()->after('window_start_time');
        });

        Schema::table('published_ad_destination_locations', function (Blueprint $table) {
            $table->time('window_start_time')->nullable()->after('address_line');
            $table->time('window_end_time')->nullable()->after('window_start_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('published_ads', function (Blueprint $table) {
            $table->dropColumn('is_fragile');
        });

        Schema::table('published_ad_pickup_locations', function (Blueprint $table) {
            $table->dropColumn(['window_start_time', 'window_end_time']);
        });

        Schema::table('published_ad_destination_locations', function (Blueprint $table) {
            $table->dropColumn(['window_start_time', 'window_end_time']);
        });
    }
};
