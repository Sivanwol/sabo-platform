<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('deletion_requested_at')->nullable()->after('banned_at');
            $table->timestamp('deletion_scheduled_at')->nullable()->after('deletion_requested_at');
            $table->timestamp('gdpr_deleted_at')->nullable()->after('deletion_scheduled_at');
            $table->boolean('gdpr_delete')->default(false)->after('gdpr_deleted_at');

            $table->index('gdpr_deleted_at');
            $table->index('deletion_scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['gdpr_deleted_at']);
            $table->dropIndex(['deletion_scheduled_at']);
            $table->dropColumn([
                'deletion_requested_at',
                'deletion_scheduled_at',
                'gdpr_deleted_at',
                'gdpr_delete',
            ]);
        });
    }
};
