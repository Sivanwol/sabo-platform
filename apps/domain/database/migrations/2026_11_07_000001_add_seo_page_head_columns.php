<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extra head fields for laravel/head (OG type/alt, schema.org type, FAQ JSON).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_pages', function (Blueprint $table): void {
            $table->string('og_type', 40)->nullable()->after('twitter_card');
            $table->string('og_image_alt', 200)->nullable()->after('og_type');
            $table->string('schema_type', 40)->nullable()->after('og_image_alt');
            $table->json('faq')->nullable()->after('schema_type');
        });
    }

    public function down(): void
    {
        Schema::table('seo_pages', function (Blueprint $table): void {
            $table->dropColumn(['og_type', 'og_image_alt', 'schema_type', 'faq']);
        });
    }
};
