<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('advertiser_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_templates');
    }
};
