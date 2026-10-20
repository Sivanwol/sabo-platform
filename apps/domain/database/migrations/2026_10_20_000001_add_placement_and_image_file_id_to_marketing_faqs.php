<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketing_faqs', function (Blueprint $table) {
            $table->string('placement', 40)->default('home')->after('id');
            $table->string('image_file_id')->nullable()->after('answer');
            $table->index(['placement', 'is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::table('marketing_faqs', function (Blueprint $table) {
            $table->dropIndex(['placement', 'is_published', 'sort_order']);
            $table->dropColumn(['placement', 'image_file_id']);
        });
    }
};
