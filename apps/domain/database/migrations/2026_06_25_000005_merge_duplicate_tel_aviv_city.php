<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Merge the duplicate "תל אביב" city (hardcoded seed row, national_code NULL)
 * into the canonical CBS record ("תל אביב - יפו", national_code "5000").
 *
 * Every city foreign key is repointed from the duplicate to the canonical id,
 * the courier pivot is de-duplicated to respect its unique (courier_profile_id,
 * city_id) pair, and the duplicate row is removed. Idempotent: once the
 * duplicate no longer exists the migration is a no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        $canonicalId = DB::table('cities')->where('national_code', '5000')->value('id')
            ?? DB::table('cities')->where('name', 'תל אביב - יפו')->value('id');

        $duplicateId = DB::table('cities')
            ->where('slug', 'tel-aviv')
            ->whereNull('national_code')
            ->when($canonicalId !== null, fn ($query) => $query->where('id', '<>', $canonicalId))
            ->value('id')
            ?? DB::table('cities')
                ->where('name', 'תל אביב')
                ->whereNull('national_code')
                ->when($canonicalId !== null, fn ($query) => $query->where('id', '<>', $canonicalId))
                ->value('id');

        if ($canonicalId === null || $duplicateId === null || $canonicalId === $duplicateId) {
            return;
        }

        DB::transaction(function () use ($canonicalId, $duplicateId): void {
            $simpleForeignKeys = [
                ['users', 'residential_city_id'],
                ['advertiser_profiles', 'city_id'],
                ['courier_profiles', 'city_id'],
                ['published_ads', 'city_id'],
                ['city_credit_prices', 'city_id'],
                ['published_ad_pickup_locations', 'city_id'],
                ['published_ad_destination_locations', 'city_id'],
            ];

            foreach ($simpleForeignKeys as [$table, $column]) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    DB::table($table)
                        ->where($column, $duplicateId)
                        ->update([$column => $canonicalId]);
                }
            }

            if (Schema::hasTable('courier_profile_city') && Schema::hasColumn('courier_profile_city', 'city_id')) {
                $pivotRows = DB::table('courier_profile_city')
                    ->where('city_id', $duplicateId)
                    ->get();

                foreach ($pivotRows as $pivotRow) {
                    $canonicalExists = DB::table('courier_profile_city')
                        ->where('courier_profile_id', $pivotRow->courier_profile_id)
                        ->where('city_id', $canonicalId)
                        ->exists();

                    if ($canonicalExists) {
                        DB::table('courier_profile_city')
                            ->where('courier_profile_id', $pivotRow->courier_profile_id)
                            ->where('city_id', $duplicateId)
                            ->delete();
                    } else {
                        DB::table('courier_profile_city')
                            ->where('courier_profile_id', $pivotRow->courier_profile_id)
                            ->where('city_id', $duplicateId)
                            ->update(['city_id' => $canonicalId]);
                    }
                }
            }

            DB::table('cities')->where('id', $duplicateId)->delete();
        });
    }

    public function down(): void
    {
        // No-op: the duplicate city was merged into the canonical CBS record and
        // its prior foreign-key associations cannot be reliably reconstructed.
    }
};
