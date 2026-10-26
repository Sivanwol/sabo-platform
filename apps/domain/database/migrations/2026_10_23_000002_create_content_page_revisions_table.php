<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Autosave and publish snapshots for content pages.
     */
    public function up(): void
    {
        Schema::create('content_page_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_page_id')->constrained('content_pages')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('kind', 32);
            $table->string('title');
            $table->string('slug');
            $table->json('content');
            $table->json('seo');
            $table->string('note')->nullable();
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['content_page_id', 'number']);
            $table->index(['content_page_id', 'kind']);
        });

        Schema::table('content_pages', function (Blueprint $table) {
            $table->foreign('published_revision_id')
                ->references('id')
                ->on('content_page_revisions')
                ->nullOnDelete();
        });
    }

    /**
     * Drop revisions and the published_revision foreign key.
     */
    public function down(): void
    {
        Schema::table('content_pages', function (Blueprint $table) {
            $table->dropForeign(['published_revision_id']);
        });

        Schema::dropIfExists('content_page_revisions');
    }
};
