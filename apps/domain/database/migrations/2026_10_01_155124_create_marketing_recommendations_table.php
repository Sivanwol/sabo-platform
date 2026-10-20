<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advertiser_profile_id')->constrained('advertiser_profiles')->cascadeOnDelete();
            $table->string('body', 280);
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->index(['is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_recommendations');
    }
};
