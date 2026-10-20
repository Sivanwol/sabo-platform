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
        Schema::create('credit_coupon_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('credit_coupon_redemption_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('normalized_email')->nullable();
            $table->string('phone')->nullable();
            $table->string('normalized_phone')->nullable();
            $table->unsignedInteger('credits')->nullable();
            $table->timestamp('redeemed_at')->nullable();
            $table->json('metadata')->default('{}');
            $table->timestamps();

            $table->index(['credit_coupon_id', 'normalized_email']);
            $table->index(['credit_coupon_id', 'normalized_phone']);
            $table->index(['credit_coupon_id', 'redeemed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_coupon_recipients');
    }
};
