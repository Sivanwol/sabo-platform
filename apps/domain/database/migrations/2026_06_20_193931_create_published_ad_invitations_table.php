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
        Schema::create('published_ad_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('published_ad_id')->constrained('published_ads')->cascadeOnDelete();
            $table->foreignId('advertiser_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('courier_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('invited_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->text('message');
            $table->string('status', 25)->default('pending');
            $table->foreignId('applied_applicant_lead_id')->nullable()->constrained('applicant_leads')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->unique(['published_ad_id', 'courier_user_id']);
            $table->index(['advertiser_profile_id', 'status']);
            $table->index(['courier_user_id', 'status']);
        });

        Schema::table('applicant_leads', function (Blueprint $table) {
            $table->foreignId('published_ad_invitation_id')
                ->nullable()
                ->after('published_ad_id')
                ->constrained('published_ad_invitations')
                ->nullOnDelete();

            $table->index(['published_ad_invitation_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applicant_leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('published_ad_invitation_id');
        });

        Schema::dropIfExists('published_ad_invitations');
    }
};
