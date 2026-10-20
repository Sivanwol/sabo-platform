<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('published_ad_city_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('published_ad_id')->constrained('published_ads')->cascadeOnDelete();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->string('kind', 15)->default('deliver');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('price_minor')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['published_ad_id', 'kind', 'sort_order']);
        });

        Schema::create('ad_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('published_ad_id')->constrained('published_ads')->cascadeOnDelete();
            $table->foreignId('applicant_lead_id')->nullable()->constrained('applicant_leads')->nullOnDelete();
            $table->foreignUuid('courier_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('won');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['published_ad_id', 'status']);
            $table->index(['courier_user_id', 'status']);
        });

        Schema::create('courier_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ad_assignment_id')->constrained('ad_assignments')->cascadeOnDelete();
            $table->foreignUuid('courier_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('author_user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();
            $table->timestamps();

            $table->index(['courier_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_reviews');
        Schema::dropIfExists('ad_assignments');
        Schema::dropIfExists('published_ad_city_allocations');
    }
};
