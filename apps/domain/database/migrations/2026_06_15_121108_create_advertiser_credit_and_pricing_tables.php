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
        Schema::create('ad_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'is_public', 'sort_order']);
        });

        Schema::create('cargo_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('ad_pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label');
            $table->string('component', 50);
            $table->string('vehicle_type', 50)->nullable();
            $table->foreignId('ad_type_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('credits')->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('metadata')->default('{}');
            $table->timestamps();

            $table->index(['component', 'is_active']);
            $table->index(['vehicle_type', 'is_active']);
        });

        Schema::create('city_credit_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('pickup_credits')->nullable();
            $table->unsignedInteger('dropoff_credits')->nullable();
            $table->timestamps();
        });

        Schema::create('credit_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('credits');
            $table->unsignedInteger('amount_minor')->nullable();
            $table->string('currency', 3)->default('ILS');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'credits']);
        });

        Schema::create('credit_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advertiser_profile_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('balance_credits')->default(0);
            $table->timestamps();
        });

        Schema::create('credit_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_wallet_id')->constrained()->cascadeOnDelete();
            $table->string('source_type', 50);
            $table->unsignedInteger('original_credits');
            $table->unsignedInteger('remaining_credits');
            $table->timestamp('granted_at');
            $table->timestamp('expires_at');
            $table->json('metadata')->default('{}');
            $table->timestamps();

            $table->index(['credit_wallet_id', 'expires_at', 'remaining_credits']);
            $table->index(['source_type', 'expires_at']);
        });

        Schema::create('credit_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_wallet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('advertiser_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('published_ad_id')->nullable()->constrained('published_ads')->nullOnDelete();
            $table->string('type', 50);
            $table->integer('credits_delta');
            $table->unsignedInteger('balance_after');
            $table->text('description')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('metadata')->default('{}');
            $table->timestamps();

            $table->index(['advertiser_profile_id', 'type']);
            $table->index(['published_ad_id', 'type']);
        });

        Schema::create('published_ad_cargo_items', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('published_ad_id')->constrained('published_ads')->cascadeOnDelete();
            $table->foreignId('cargo_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->nullable();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamps();

            $table->index(['published_ad_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('published_ad_cargo_items');
        Schema::dropIfExists('credit_ledger_entries');
        Schema::dropIfExists('credit_lots');
        Schema::dropIfExists('credit_wallets');
        Schema::dropIfExists('credit_packages');
        Schema::dropIfExists('city_credit_prices');
        Schema::dropIfExists('ad_pricing_rules');
        Schema::dropIfExists('cargo_types');
        Schema::dropIfExists('ad_types');
    }
};
