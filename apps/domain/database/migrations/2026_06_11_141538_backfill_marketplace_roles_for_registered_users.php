<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('roles') || ! Schema::hasTable('model_has_roles')) {
            return;
        }

        $roleIds = [
            'advertiser' => $this->roleId('advertiser_user'),
            'delivery' => $this->roleId('delivery_user'),
        ];

        DB::table('users')
            ->select(['id', 'account_type'])
            ->whereIn('account_type', array_keys($roleIds))
            ->orderBy('id')
            ->cursor()
            ->each(function (object $user) use ($roleIds): void {
                $roleId = $roleIds[(string) $user->account_type] ?? null;

                if ($roleId === null) {
                    return;
                }

                DB::table('model_has_roles')->updateOrInsert([
                    'role_id' => $roleId,
                    'model_type' => 'App\\Models\\User',
                    'model_id' => $user->id,
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }

    private function roleId(string $roleName): int
    {
        $roleId = DB::table('roles')
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->value('id');

        if ($roleId !== null) {
            return (int) $roleId;
        }

        return (int) DB::table('roles')->insertGetId([
            'name' => $roleName,
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
