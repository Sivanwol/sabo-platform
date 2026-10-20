<?php

use App\Support\VehiclePlateRegistry;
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
        Schema::table('courier_vehicles', function (Blueprint $table) {
            $table->string('normalized_vehicle_identifier')->nullable()->after('vehicle_identifier');
        });

        DB::table('courier_vehicles')
            ->whereNotNull('vehicle_identifier')
            ->orderBy('id')
            ->eachById(function (object $vehicle): void {
                DB::table('courier_vehicles')
                    ->where('id', $vehicle->id)
                    ->update([
                        'normalized_vehicle_identifier' => VehiclePlateRegistry::normalize($vehicle->vehicle_identifier),
                    ]);
            });

        Schema::table('courier_vehicles', function (Blueprint $table) {
            $table->unique('normalized_vehicle_identifier');
        });

        Schema::create('vehicle_duplicate_reports', function (Blueprint $table) {
            $table->id();
            $table->string('vehicle_identifier');
            $table->string('normalized_vehicle_identifier');
            $table->foreignUuid('attempting_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('existing_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('existing_courier_vehicle_id')->nullable()->constrained('courier_vehicles')->nullOnDelete();
            $table->string('context', 50);
            $table->string('attempting_phone')->nullable();
            $table->string('existing_phone')->nullable();
            $table->string('status', 25)->default('open');
            $table->json('metadata')->default('{}');
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('normalized_vehicle_identifier');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_duplicate_reports');

        Schema::table('courier_vehicles', function (Blueprint $table) {
            $table->dropUnique(['normalized_vehicle_identifier']);
            $table->dropColumn('normalized_vehicle_identifier');
        });
    }
};
