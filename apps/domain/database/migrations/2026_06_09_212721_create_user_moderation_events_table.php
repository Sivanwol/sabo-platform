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
        Schema::create('user_moderation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('status_from', 25)->nullable();
            $table->string('status_to', 25)->nullable();
            $table->string('reason_category', 50)->nullable();
            $table->text('reason')->nullable();
            $table->json('ban_targets')->nullable();
            $table->string('target_email')->nullable();
            $table->string('target_phone')->nullable();
            $table->string('target_account_type', 30)->nullable();
            $table->json('target_roles')->default('[]');
            $table->json('metadata')->default('{}');
            $table->timestamps();

            $table->index(['target_user_id', 'created_at']);
            $table->index(['actor_user_id', 'created_at']);
            $table->index(['action']);
            $table->index(['reason_category']);
            $table->index(['target_email']);
            $table->index(['target_phone']);
            $table->index(['created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_moderation_events');
    }
};
