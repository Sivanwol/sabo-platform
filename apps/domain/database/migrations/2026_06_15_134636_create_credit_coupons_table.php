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
        Schema::create('credit_coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedInteger('credits');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('max_redemptions')->nullable();
            $table->unsignedInteger('max_redemptions_per_advertiser')->default(1);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('metadata')->default('{}');
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'expires_at']);
        });

        Schema::create('credit_coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('advertiser_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('credit_wallet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('credit_lot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('credit_ledger_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('credits');
            $table->timestamp('redeemed_at');
            $table->json('metadata')->default('{}');
            $table->timestamps();

            $table->index(['advertiser_profile_id', 'redeemed_at']);
            $table->index(['credit_coupon_id', 'advertiser_profile_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_coupon_redemptions');
        Schema::dropIfExists('credit_coupons');
    }
};
