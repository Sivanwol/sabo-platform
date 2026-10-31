<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('password')->nullable()->change();
            $table->string('gender', 20)->nullable()->after('birth_date');
            $table->string('address_line', 255)->nullable()->after('gender');
            $table->timestamp('terms_accepted_at')->nullable()->after('address_line');
            $table->boolean('marketing_opt_in')->default(false)->after('terms_accepted_at');
            $table->string('user_type', 30)->nullable()->after('account_type');
            $table->boolean('unlimited_access')->default(false)->after('user_type');
            $table->string('registration_source', 30)->nullable()->after('unlimited_access');
        });

        Schema::table('user_sessions', function (Blueprint $table): void {
            $table->foreignUuid('impersonator_user_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('return_url', 500)->nullable()->after('impersonator_user_id');
        });

        // Customer OTP keys may be an email when channel=email (login by email).
        Schema::table('phone_verification_codes', function (Blueprint $table): void {
            $table->string('phone', 255)->change();
        });
    }

    public function down(): void
    {
        Schema::table('user_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('impersonator_user_id');
            $table->dropColumn('return_url');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'gender',
                'address_line',
                'terms_accepted_at',
                'marketing_opt_in',
                'user_type',
                'unlimited_access',
                'registration_source',
            ]);
            $table->string('password')->nullable(false)->change();
        });

        Schema::table('phone_verification_codes', function (Blueprint $table): void {
            $table->string('phone', 20)->change();
        });
    }
};
