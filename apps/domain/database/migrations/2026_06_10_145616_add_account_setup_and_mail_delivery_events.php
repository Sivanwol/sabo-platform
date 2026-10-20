<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
        });

        Schema::table('fulfillment_exports', function (Blueprint $table): void {
            $legacyColumn = 'send'.'grid_payload';

            if (Schema::hasColumn('fulfillment_exports', $legacyColumn)) {
                $table->renameColumn($legacyColumn, 'mail_payload');
            }
        });

        Schema::create('mail_delivery_events', function (Blueprint $table): void {
            $table->id();
            $table->string('template_key');
            $table->string('mailer', 50)->nullable();
            $table->string('recipient');
            $table->string('subject')->nullable();
            $table->string('status', 25)->default('queued');
            $table->string('provider_message_id')->nullable();
            $table->json('context')->default('{}');
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index(['template_key', 'status']);
            $table->index(['recipient', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_delivery_events');

        Schema::table('fulfillment_exports', function (Blueprint $table): void {
            $legacyColumn = 'send'.'grid_payload';

            if (Schema::hasColumn('fulfillment_exports', 'mail_payload')) {
                $table->renameColumn('mail_payload', $legacyColumn);
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['must_change_password', 'password_changed_at']);
        });
    }
};
