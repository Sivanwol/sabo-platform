<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('advertiser_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable()->change();
            $table->string('custom_category')->nullable()->after('category_id');
        });

        Schema::table('published_ads', function (Blueprint $table) {
            $table->unsignedBigInteger('category_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('advertiser_profiles', function (Blueprint $table) {
            $table->dropColumn('custom_category');
        });

        $fallbackCategoryId = DB::table('categories')->orderBy('id')->value('id');

        // Without a valid category to backfill orphaned rows, restoring NOT NULL
        // would fail. Leave the columns nullable in that case.
        if ($fallbackCategoryId === null) {
            return;
        }

        DB::table('advertiser_profiles')->whereNull('category_id')->update(['category_id' => $fallbackCategoryId]);
        DB::table('published_ads')->whereNull('category_id')->update(['category_id' => $fallbackCategoryId]);

        Schema::table('advertiser_profiles', function (Blueprint $table) use ($fallbackCategoryId) {
            $table->unsignedBigInteger('category_id')->default($fallbackCategoryId)->nullable(false)->change();
        });

        Schema::table('published_ads', function (Blueprint $table) use ($fallbackCategoryId) {
            $table->unsignedBigInteger('category_id')->default($fallbackCategoryId)->nullable(false)->change();
        });
    }
};
