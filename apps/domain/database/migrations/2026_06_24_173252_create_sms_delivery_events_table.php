<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_delivery_events', function (Blueprint $table): void {
            $table->id();
            $table->string('purpose', 50)->default('phone_verification');
            $table->string('provider', 50)->nullable();
            $table->string('recipient');
            $table->string('status', 25)->default('sending');
            $table->string('provider_message_id')->nullable();
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->json('context')->default('{}');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['purpose', 'status']);
            $table->index(['recipient', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_delivery_events');
    }
};
