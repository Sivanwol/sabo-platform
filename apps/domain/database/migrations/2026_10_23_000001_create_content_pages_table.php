<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Staff-built public pages with draft/publish and SEO.
     */
    public function up(): void
    {
        Schema::create('content_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('status', 32)->default('draft');
            $table->json('draft_content')->nullable();
            $table->json('draft_seo')->nullable();
            $table->unsignedBigInteger('published_revision_id')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->boolean('show_in_footer')->default(false);
            $table->string('footer_label')->nullable();
            $table->unsignedInteger('footer_order')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->foreignUuid('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['show_in_footer', 'footer_order']);
        });
    }

    /**
     * Drop content pages.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_pages');
    }
};
