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
        Schema::table('advertiser_profiles', function (Blueprint $table) {
            $table->json('operating_schedule')
                ->default(json_encode([
                    'sunday' => ['enabled' => false, 'all_day' => false, 'slots' => []],
                    'monday' => ['enabled' => false, 'all_day' => false, 'slots' => []],
                    'tuesday' => ['enabled' => false, 'all_day' => false, 'slots' => []],
                    'wednesday' => ['enabled' => false, 'all_day' => false, 'slots' => []],
                    'thursday' => ['enabled' => false, 'all_day' => false, 'slots' => []],
                    'friday' => ['enabled' => false, 'all_day' => false, 'slots' => []],
                    'saturday' => ['enabled' => false, 'all_day' => false, 'slots' => []],
                ], JSON_THROW_ON_ERROR))
                ->after('operating_hours_end');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('advertiser_profiles', function (Blueprint $table) {
            $table->dropColumn('operating_schedule');
        });
    }
};
