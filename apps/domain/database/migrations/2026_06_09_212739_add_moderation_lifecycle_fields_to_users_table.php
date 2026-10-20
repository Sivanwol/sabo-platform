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
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->after('onboarding_password_confirmed_at');
            $table->timestamp('suspended_until')->nullable()->after('suspended_at');
            $table->timestamp('banned_at')->nullable()->after('suspended_until');
            $table->json('ban_targets')->nullable()->after('banned_at');
            $table->text('moderation_reason')->nullable()->after('ban_targets');
            $table->foreignUuid('moderated_by_user_id')
                ->nullable()
                ->after('moderation_reason')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['moderated_by_user_id']);
            $table->dropColumn([
                'suspended_at',
                'suspended_until',
                'banned_at',
                'ban_targets',
                'moderation_reason',
                'moderated_by_user_id',
            ]);
        });
    }
};
