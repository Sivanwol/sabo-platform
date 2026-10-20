<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('published_ad_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('published_ad_id')->constrained('published_ads')->cascadeOnDelete();
            $table->foreignId('advertiser_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 50);
            $table->string('session_key')->nullable();
            $table->string('ip_hash')->nullable();
            $table->json('metadata')->default('{}');
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['advertiser_profile_id', 'event_type', 'occurred_at']);
            $table->index(['published_ad_id', 'event_type', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('published_ad_events');
    }
};
