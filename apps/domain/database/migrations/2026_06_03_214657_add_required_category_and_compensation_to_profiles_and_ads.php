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
        if (! Schema::hasColumn('advertiser_profiles', 'category_id')) {
            Schema::table('advertiser_profiles', function (Blueprint $table) {
                $table->foreignId('category_id')
                    ->default(4)
                    ->after('city_id')
                    ->constrained('categories')
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasColumn('published_ads', 'category_id')) {
            Schema::table('published_ads', function (Blueprint $table) {
                $table->foreignId('category_id')
                    ->default(4)
                    ->after('city_id')
                    ->constrained('categories')
                    ->restrictOnDelete();
                $table->string('compensation_mode', 25)
                    ->default('fixed')
                    ->after('delivery_count');
                $table->unsignedInteger('compensation_amount_minor')
                    ->default(15000)
                    ->after('compensation_mode');
                $table->string('compensation_currency', 3)
                    ->default('ILS')
                    ->after('compensation_amount_minor');
                $table->decimal('estimated_hours', 5, 2)
                    ->nullable()
                    ->after('compensation_currency');
                $table->unsignedSmallInteger('estimated_days')
                    ->nullable()
                    ->after('estimated_hours');
                $table->unsignedSmallInteger('estimated_dropoffs')
                    ->nullable()
                    ->after('estimated_days');

                $table->index(['category_id', 'status']);
                $table->index(['compensation_mode', 'compensation_amount_minor']);
            });
        }

        DB::table('published_ads')
            ->where('compensation_amount_minor', 0)
            ->update([
                'compensation_amount_minor' => 15000,
                'estimated_dropoffs' => DB::raw('delivery_count'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('published_ads', 'category_id')) {
            Schema::table('published_ads', function (Blueprint $table) {
                $table->dropIndex(['category_id', 'status']);
                $table->dropIndex(['compensation_mode', 'compensation_amount_minor']);
                $table->dropConstrainedForeignId('category_id');
                $table->dropColumn([
                    'compensation_mode',
                    'compensation_amount_minor',
                    'compensation_currency',
                    'estimated_hours',
                    'estimated_days',
                    'estimated_dropoffs',
                ]);
            });
        }

        if (Schema::hasColumn('advertiser_profiles', 'category_id')) {
            Schema::table('advertiser_profiles', function (Blueprint $table) {
                $table->dropConstrainedForeignId('category_id');
            });
        }
    }
};
