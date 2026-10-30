<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persist the SEO fields the backoffice form already edits.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_pages', function (Blueprint $table): void {
            $table->string('keywords', 500)->nullable()->after('description');
            $table->string('canonical', 500)->nullable()->after('keywords');
            $table->string('robots', 100)->nullable()->after('canonical');
            $table->string('og_title', 160)->nullable()->after('robots');
            $table->string('og_description', 320)->nullable()->after('og_title');
            $table->string('og_image', 500)->nullable()->after('og_description');
            $table->string('twitter_card', 50)->nullable()->after('og_image');
        });
    }

    public function down(): void
    {
        Schema::table('seo_pages', function (Blueprint $table): void {
            $table->dropColumn([
                'keywords',
                'canonical',
                'robots',
                'og_title',
                'og_description',
                'og_image',
                'twitter_card',
            ]);
        });
    }
};
