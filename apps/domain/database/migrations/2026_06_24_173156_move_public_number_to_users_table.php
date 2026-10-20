<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'public_number')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('public_number')->nullable()->unique()->after('phone');
            });
        }

        DB::table('users')
            ->whereNull('public_number')
            ->orderBy('id')
            ->select(['id'])
            ->each(function (object $user): void {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['public_number' => $this->uniquePublicNumber()]);
            });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN public_number SET NOT NULL');
        }

        if (Schema::hasColumn('advertiser_profiles', 'public_number')) {
            Schema::table('advertiser_profiles', function (Blueprint $table) {
                $table->dropUnique('advertiser_profiles_public_number_unique');
            });

            Schema::table('advertiser_profiles', function (Blueprint $table) {
                $table->dropColumn('public_number');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('advertiser_profiles', 'public_number')) {
            Schema::table('advertiser_profiles', function (Blueprint $table) {
                $table->string('public_number')->nullable()->unique()->after('id');
            });
        }

        if (Schema::hasColumn('users', 'public_number') && Schema::hasColumn('advertiser_profiles', 'public_number')) {
            DB::table('advertiser_profiles')
                ->whereNull('public_number')
                ->orderBy('id')
                ->each(function (object $profile): void {
                    $userPublicNumber = DB::table('users')
                        ->where('id', $profile->user_id)
                        ->value('public_number');

                    if ($userPublicNumber !== null) {
                        DB::table('advertiser_profiles')
                            ->where('id', $profile->id)
                            ->update(['public_number' => $userPublicNumber]);
                    }
                });
        }

        if (Schema::hasColumn('users', 'public_number')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('public_number');
            });
        }
    }

    private function uniquePublicNumber(): string
    {
        do {
            $number = (string) random_int(2, 9);

            for ($i = 1; $i < 7; $i++) {
                $number .= (string) random_int(0, 9);
            }
        } while (DB::table('users')->where('public_number', $number)->exists());

        return $number;
    }
};
