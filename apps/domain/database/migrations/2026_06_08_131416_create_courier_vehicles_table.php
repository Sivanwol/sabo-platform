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
        Schema::create('courier_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_profile_id')->constrained()->cascadeOnDelete();
            $table->string('vehicle_type', 50);
            $table->string('vehicle_identifier')->nullable();
            $table->json('vehicle_accessories')->default('[]');
            $table->boolean('vehicle_test_valid')->nullable();
            $table->boolean('insurance_valid')->nullable();
            $table->timestamps();

            $table->index(['courier_profile_id', 'vehicle_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courier_vehicles');
    }
};
