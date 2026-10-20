<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('residential_city_id')
                ->nullable()
                ->after('phone')
                ->constrained('cities')
                ->nullOnDelete();
            $table->string('residential_street')->nullable()->after('residential_city_id');
            $table->string('residential_building_number', 50)->nullable()->after('residential_street');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('residential_city_id');
            $table->dropColumn(['residential_street', 'residential_building_number']);
        });
    }
};
