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
        Schema::table('published_ads', function (Blueprint $table) {
            if (! Schema::hasColumn('published_ads', 'ad_type_id')) {
                $table->foreignId('ad_type_id')->nullable()->after('advertiser_profile_id')->constrained()->restrictOnDelete();
            }

            if (! Schema::hasColumn('published_ads', 'live_days')) {
                $table->unsignedSmallInteger('live_days')->default(1)->after('delivery_count');
            }

            if (! Schema::hasColumn('published_ads', 'courier_payment_methods')) {
                $table->json('courier_payment_methods')->default('[]')->after('live_days');
                $table->string('courier_payment_timing', 25)->nullable()->after('courier_payment_methods');
            }

            if (! Schema::hasColumn('published_ads', 'charged_credits')) {
                $table->unsignedInteger('charged_credits')->default(0)->after('courier_payment_timing');
                $table->json('pricing_snapshot')->default('{}')->after('charged_credits');
                $table->timestamp('terms_accepted_at')->nullable()->after('pricing_snapshot');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('published_ads', function (Blueprint $table) {
            if (Schema::hasColumn('published_ads', 'ad_type_id')) {
                $table->dropConstrainedForeignId('ad_type_id');
            }

            $table->dropColumn([
                'live_days',
                'courier_payment_methods',
                'courier_payment_timing',
                'charged_credits',
                'pricing_snapshot',
                'terms_accepted_at',
            ]);
        });
    }
};
