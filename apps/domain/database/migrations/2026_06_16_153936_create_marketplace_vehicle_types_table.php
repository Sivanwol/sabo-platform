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
        Schema::create('marketplace_vehicle_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name');
            $table->unsignedInteger('max_weight_kg')->default(0);
            $table->boolean('requires_license')->default(false);
            $table->boolean('requires_motorized_confirmations')->default(false);
            $table->json('accepted_license_types')->default('[]');
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_advertiser_visible')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        $now = now();

        DB::table('marketplace_vehicle_types')->insert([
            [
                'slug' => 'bicycle_scooter',
                'name' => __('vehicles.types.bicycle_scooter'),
                'max_weight_kg' => 15,
                'requires_license' => false,
                'requires_motorized_confirmations' => false,
                'accepted_license_types' => json_encode([]),
                'is_active' => true,
                'is_advertiser_visible' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'motorcycle',
                'name' => __('vehicles.types.motorcycle'),
                'max_weight_kg' => 15,
                'requires_license' => true,
                'requires_motorized_confirmations' => true,
                'accepted_license_types' => json_encode(['a2', 'a1', 'a']),
                'is_active' => true,
                'is_advertiser_visible' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'private_car',
                'name' => __('vehicles.types.private_car'),
                'max_weight_kg' => 50,
                'requires_license' => true,
                'requires_motorized_confirmations' => true,
                'accepted_license_types' => json_encode(['b']),
                'is_active' => true,
                'is_advertiser_visible' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'small_commercial',
                'name' => __('vehicles.types.small_commercial'),
                'max_weight_kg' => 300,
                'requires_license' => true,
                'requires_motorized_confirmations' => true,
                'accepted_license_types' => json_encode(['b', 'c1']),
                'is_active' => true,
                'is_advertiser_visible' => true,
                'sort_order' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'large_commercial',
                'name' => __('vehicles.types.large_commercial'),
                'max_weight_kg' => 1000,
                'requires_license' => true,
                'requires_motorized_confirmations' => true,
                'accepted_license_types' => json_encode(['c1', 'c', 'c_plus_e']),
                'is_active' => true,
                'is_advertiser_visible' => false,
                'sort_order' => 5,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marketplace_vehicle_types');
    }
};
