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
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('status', 25)->default('active');
            $table->timestamps();

            $table->index(['status']);
        });

        Schema::create('advertiser_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->string('advertiser_type', 25)->default('private_person');
            $table->string('display_name')->nullable();
            $table->string('street');
            $table->string('building_number', 50);
            $table->string('unit_type', 25)->nullable();
            $table->string('unit_number')->nullable();
            $table->string('floor')->nullable();
            $table->string('entrance')->nullable();
            $table->text('arrival_notes')->nullable();
            $table->json('product_types')->default('[]');
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();
            $table->json('default_courier_payment_methods')->default('[]');
            $table->string('default_courier_payment_timing', 25)->nullable();
            $table->json('operating_days')->default('[]');
            $table->time('operating_hours_start')->nullable();
            $table->time('operating_hours_end')->nullable();
            $table->json('packaging_types')->default('[]');
            $table->timestamps();

            $table->index(['advertiser_type']);
            $table->index(['city_id']);
        });

        Schema::create('courier_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->string('profile_image_path')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('street')->nullable();
            $table->string('building_number', 50)->nullable();
            $table->string('unit_type', 25)->nullable();
            $table->string('unit_number')->nullable();
            $table->string('vehicle_type', 50);
            $table->json('vehicle_accessories')->default('[]');
            $table->json('equipment')->default('[]');
            $table->json('license_types')->default('[]');
            $table->string('vehicle_identifier')->nullable();
            $table->boolean('vehicle_test_valid')->nullable();
            $table->boolean('insurance_valid')->nullable();
            $table->string('business_activity_type', 30)->nullable();
            $table->json('payment_methods')->default('[]');
            $table->json('board_preferences')->default('{}');
            $table->text('bio')->nullable();
            $table->timestamps();

            $table->index(['city_id']);
            $table->index(['vehicle_type']);
        });

        Schema::create('courier_profile_city', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_profile_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['courier_profile_id', 'city_id']);
            $table->index(['city_id']);
        });

        Schema::create('published_ads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('public_number')->unique();
            $table->foreignId('advertiser_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('created_by_admin_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('body');
            $table->unsignedSmallInteger('delivery_count')->default(1);
            $table->unsignedSmallInteger('live_days')->default(1);
            $table->json('courier_payment_methods')->default('[]');
            $table->string('courier_payment_timing', 25)->nullable();
            $table->unsignedInteger('charged_credits')->default(0);
            $table->json('pricing_snapshot')->default('{}');
            $table->timestamp('terms_accepted_at')->nullable();
            $table->json('allowed_vehicle_types')->nullable();
            $table->json('custom_applicant_questions')->default('[]');
            $table->boolean('payment_required')->default(false);
            $table->string('payment_status', 25)->default('not_required');
            $table->boolean('is_internal')->default(false);
            $table->text('internal_note')->nullable();
            $table->unsignedSmallInteger('weight')->default(1);
            $table->string('status', 25)->default('draft');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamps();

            $table->index(['advertiser_profile_id', 'status']);
            $table->index(['city_id', 'status']);
            $table->index(['payment_status']);
            $table->index(['is_internal']);
        });

        Schema::create('applicant_leads', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('published_ad_id')->constrained('published_ads')->cascadeOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('phone');
            $table->string('vehicle_type');
            $table->boolean('phone_verified')->default(false);
            $table->json('custom_answers')->default('{}');
            $table->string('match_status', 25)->default('pending');
            $table->string('payment_match_status', 25)->default('pending');
            $table->string('status', 25)->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['published_ad_id', 'status']);
            $table->index(['phone']);
        });

        Schema::create('dynamic_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advertiser_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('published_ad_id')->nullable()->constrained('published_ads')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('context', 50)->default('external');
            $table->json('schema')->default('[]');
            $table->string('status', 25)->default('active');
            $table->timestamps();

            $table->index(['context', 'status']);
        });

        Schema::create('dynamic_form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dynamic_form_id')->constrained()->cascadeOnDelete();
            $table->foreignId('applicant_lead_id')->nullable()->constrained()->nullOnDelete();
            $table->json('answers')->default('{}');
            $table->json('meta')->default('{}');
            $table->string('status', 25)->default('submitted');
            $table->timestamps();

            $table->index(['dynamic_form_id', 'status']);
        });

        Schema::create('payment_intents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('advertiser_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('published_ad_id')->nullable()->constrained('published_ads')->nullOnDelete();
            $table->string('provider')->default('cardcom');
            $table->string('local_reference')->unique();
            $table->string('cardcom_low_profile_code')->nullable();
            $table->string('payment_url')->nullable();
            $table->unsignedInteger('amount_minor')->default(0);
            $table->string('currency', 3)->default('ILS');
            $table->decimal('vat_rate', 5, 2)->default(18);
            $table->string('status', 25)->default('pending');
            $table->json('request_payload')->default('{}');
            $table->json('response_payload')->default('{}');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['provider', 'status']);
            $table->index(['advertiser_profile_id', 'status']);
            $table->index(['published_ad_id', 'status']);
        });

        Schema::create('payment_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_intent_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('advertiser_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('published_ad_id')->nullable()->constrained('published_ads')->nullOnDelete();
            $table->string('provider')->default('cardcom');
            $table->string('transaction_id')->nullable();
            $table->string('document_number')->nullable();
            $table->string('return_value')->nullable();
            $table->unsignedInteger('amount_minor')->default(0);
            $table->string('currency', 3)->default('ILS');
            $table->string('status', 25)->default('unmatched');
            $table->json('raw_payload')->default('{}');
            $table->timestamp('ordered_at')->nullable();
            $table->timestamps();

            $table->index(['provider', 'status']);
            $table->index(['transaction_id']);
            $table->index(['document_number']);
            $table->index(['return_value']);
        });

        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_intent_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 25)->default('refund');
            $table->unsignedInteger('amount_minor')->default(0);
            $table->string('currency', 3)->default('ILS');
            $table->text('reason')->nullable();
            $table->string('status', 25)->default('pending');
            $table->json('request_payload')->default('{}');
            $table->json('response_payload')->default('{}');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['payment_order_id', 'status']);
            $table->index(['type', 'status']);
        });

        Schema::create('fulfillment_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('published_ad_id')->constrained('published_ads')->cascadeOnDelete();
            $table->foreignId('advertiser_profile_id')->constrained()->cascadeOnDelete();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('filename');
            $table->json('recipients')->default('[]');
            $table->string('status', 25)->default('pending');
            $table->json('mail_payload')->default('{}');
            $table->json('download_audit')->default('[]');
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['published_ad_id', 'filename']);
            $table->index(['advertiser_profile_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fulfillment_exports');
        Schema::dropIfExists('refund_requests');
        Schema::dropIfExists('payment_orders');
        Schema::dropIfExists('payment_intents');
        Schema::dropIfExists('dynamic_form_submissions');
        Schema::dropIfExists('dynamic_forms');
        Schema::dropIfExists('applicant_leads');
        Schema::dropIfExists('published_ads');
        Schema::dropIfExists('courier_profile_city');
        Schema::dropIfExists('courier_profiles');
        Schema::dropIfExists('advertiser_profiles');
        Schema::dropIfExists('cities');
    }
};
