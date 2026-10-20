<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('published_ads', function (Blueprint $table): void {
            $table->timestamp('scheduled_publish_at')->nullable()->after('ends_at');
            $table->unsignedSmallInteger('applicant_window_extensions')->default(0)->after('applications_close_at');
            $table->unsignedSmallInteger('applicant_pool_purchase_count')->default(0)->after('purchased_applicant_slots');
        });
    }

    public function down(): void
    {
        Schema::table('published_ads', function (Blueprint $table): void {
            $table->dropColumn([
                'scheduled_publish_at',
                'applicant_window_extensions',
                'applicant_pool_purchase_count',
            ]);
        });
    }
};
