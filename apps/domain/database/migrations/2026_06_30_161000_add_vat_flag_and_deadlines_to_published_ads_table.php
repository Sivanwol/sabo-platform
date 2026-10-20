<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('published_ads', function (Blueprint $table): void {
            $table->boolean('price_includes_vat')->default(false)->after('advertiser_payment_minor');
            $table->timestamp('pickup_deadline_at')->nullable()->after('return_deadline_at');
            $table->timestamp('delivery_deadline_at')->nullable()->after('pickup_deadline_at');
        });
    }

    public function down(): void
    {
        Schema::table('published_ads', function (Blueprint $table): void {
            $table->dropColumn(['price_includes_vat', 'pickup_deadline_at', 'delivery_deadline_at']);
        });
    }
};
