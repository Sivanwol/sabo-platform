<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('first_name')->nullable()->after('id');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('phone')->nullable()->unique()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->string('account_type', 30)->nullable()->after('password');
            $table->string('status', 25)->default('active')->after('account_type');
            $table->timestamp('onboarding_completed_at')->nullable()->after('status');
            $table->timestamp('onboarding_expires_at')->nullable()->after('onboarding_completed_at');
            $table->timestamp('onboarding_password_confirmed_at')->nullable()->after('onboarding_expires_at');
        });

        foreach (DB::table('users')->orderBy('id')->cursor() as $user) {
            $nameParts = str((string) $user->name)->squish()->explode(' ', 2);

            DB::table('users')
                ->where('id', $user->id)
                ->update([
                    'first_name' => $nameParts->first() ?: $user->name,
                    'last_name' => $nameParts->get(1, ''),
                    'status' => 'active',
                    'onboarding_completed_at' => $user->created_at,
                ]);
        }

        Schema::table('cities', function (Blueprint $table): void {
            $table->string('national_code')->nullable()->unique()->after('id');
        });

        Schema::create('onboarding_verification_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20);
            $table->string('target');
            $table->string('code_hash');
            $table->timestamp('sent_at');
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'channel', 'target']);
            $table->index(['channel', 'target', 'sent_at']);
        });

        if (Schema::hasTable('roles')) {
            DB::table('roles')
                ->where('name', 'business_owner')
                ->update(['name' => 'advertiser_user']);
            DB::table('roles')
                ->where('name', 'courier')
                ->update(['name' => 'delivery_user']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('roles')) {
            DB::table('roles')
                ->where('name', 'advertiser_user')
                ->update(['name' => 'business_owner']);
            DB::table('roles')
                ->where('name', 'delivery_user')
                ->update(['name' => 'courier']);
        }

        Schema::dropIfExists('onboarding_verification_codes');

        Schema::table('cities', function (Blueprint $table): void {
            $table->dropColumn('national_code');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'first_name',
                'last_name',
                'phone',
                'phone_verified_at',
                'account_type',
                'status',
                'onboarding_completed_at',
                'onboarding_expires_at',
                'onboarding_password_confirmed_at',
            ]);
        });
    }
};
