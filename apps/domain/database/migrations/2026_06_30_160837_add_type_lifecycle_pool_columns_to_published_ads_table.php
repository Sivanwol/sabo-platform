<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('published_ads', function (Blueprint $table): void {
            // Kind-specific fields
            $table->string('direction', 25)->nullable()->after('title');
            $table->string('employment_type', 25)->nullable()->after('direction');
            $table->timestamp('work_starts_at')->nullable()->after('employment_type');
            $table->timestamp('work_ends_at')->nullable()->after('work_starts_at');
            $table->time('work_window_start_time')->nullable()->after('work_ends_at');
            $table->time('work_window_end_time')->nullable()->after('work_window_start_time');
            $table->unsignedSmallInteger('avg_daily_deliveries')->nullable()->after('work_window_end_time');
            $table->unsignedInteger('advertiser_payment_minor')->nullable()->after('avg_daily_deliveries');
            $table->foreignId('return_city_id')->nullable()->after('advertiser_payment_minor')->constrained('cities')->nullOnDelete();
            $table->string('return_address_line')->nullable()->after('return_city_id');
            $table->timestamp('return_deadline_at')->nullable()->after('return_address_line');

            // Lifecycle
            $table->timestamp('applications_close_at')->nullable()->after('ends_at');
            $table->unsignedSmallInteger('extensions_count')->default(0)->after('applications_close_at');
            $table->timestamp('extension_warned_at')->nullable()->after('extensions_count');

            // Applicant pool
            $table->unsignedInteger('applicant_pool_size')->default(0)->after('extension_warned_at');
            $table->unsignedInteger('purchased_applicant_slots')->default(0)->after('applicant_pool_size');
            $table->unsignedInteger('revealed_applicant_count')->default(0)->after('purchased_applicant_slots');
        });
    }

    public function down(): void
    {
        Schema::table('published_ads', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('return_city_id');
            $table->dropColumn([
                'direction',
                'employment_type',
                'work_starts_at',
                'work_ends_at',
                'work_window_start_time',
                'work_window_end_time',
                'avg_daily_deliveries',
                'advertiser_payment_minor',
                'return_address_line',
                'return_deadline_at',
                'applications_close_at',
                'extensions_count',
                'extension_warned_at',
                'applicant_pool_size',
                'purchased_applicant_slots',
                'revealed_applicant_count',
            ]);
        });
    }
};
