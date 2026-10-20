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
            $table->text('pickup_address')->nullable()->after('body');
            $table->text('destination_address')->nullable()->after('pickup_address');
            $table->json('pickup_items')->default('[]')->after('destination_address');
            $table->json('destinations')->default('[]')->after('pickup_items');
            $table->decimal('total_pickup_weight_kg', 8, 2)->nullable()->after('destinations');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('published_ads', function (Blueprint $table) {
            $table->dropColumn([
                'pickup_address',
                'destination_address',
                'pickup_items',
                'destinations',
                'total_pickup_weight_kg',
            ]);
        });
    }
};
