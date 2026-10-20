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
        if (Schema::hasColumn('advertiser_profiles', 'public_number')) {
            return;
        }

        Schema::table('advertiser_profiles', function (Blueprint $table) {
            $table->unsignedInteger('public_number')->nullable()->unique()->after('id');
        });

        DB::table('advertiser_profiles')
            ->orderBy('id')
            ->select(['id'])
            ->each(function (object $profile): void {
                do {
                    $publicNumber = random_int(100000, 999999);
                } while (DB::table('advertiser_profiles')->where('public_number', $publicNumber)->exists());

                DB::table('advertiser_profiles')
                    ->where('id', $profile->id)
                    ->update(['public_number' => $publicNumber]);
            });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE advertiser_profiles ALTER COLUMN public_number SET NOT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('advertiser_profiles', 'public_number')) {
            return;
        }

        Schema::table('advertiser_profiles', function (Blueprint $table) {
            $table->dropColumn('public_number');
        });
    }
};
