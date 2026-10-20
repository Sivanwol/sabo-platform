<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = collect(['super_admin', 'admin', 'operator', 'advertiser_user', 'delivery_user'])
            ->mapWithKeys(fn (string $role): array => [$role => Role::findOrCreate($role, 'web')]);

        $resources = [
            'Activity',
            'AdPricingRule',
            'AdType',
            'ApplicantLead',
            'AdvertiserProfile',
            'CargoType',
            'Category',
            'City',
            'CityCreditPrice',
            'CourierProfile',
            'CreditCoupon',
            'CreditCouponRecipient',
            'CreditLedgerEntry',
            'CreditPackage',
            'CreditWallet',
            'DynamicForm',
            'DynamicFormSubmission',
            'FulfillmentExport',
            'PaymentIntent',
            'PaymentOrder',
            'PublishedAd',
            'MonthlyCreditOverride',
            'RefundRequest',
            'Role',
            'User',
            'UserModerationEvent',
        ];

        $methods = [
            'ViewAny',
            'View',
            'Create',
            'Update',
            'Delete',
            'DeleteAny',
            'Restore',
            'ForceDelete',
            'ForceDeleteAny',
            'RestoreAny',
            'Replicate',
            'Reorder',
        ];

        $permissions = collect($resources)
            ->flatMap(fn (string $resource): array => collect($methods)
                ->map(fn (string $method): string => "{$method}:{$resource}")
                ->all())
            ->map(fn (string $permission): Permission => Permission::findOrCreate($permission, 'web'));

        $roles['super_admin']->syncPermissions($permissions);
        $roles['admin']->syncPermissions($permissions->reject(
            fn (Permission $permission): bool => str_ends_with($permission->name, ':Role')
        ));

        $operatorResources = [
            'Activity',
            'AdPricingRule',
            'AdType',
            'ApplicantLead',
            'AdvertiserProfile',
            'CargoType',
            'Category',
            'City',
            'CityCreditPrice',
            'CourierProfile',
            'CreditCoupon',
            'CreditCouponRecipient',
            'CreditLedgerEntry',
            'CreditPackage',
            'CreditWallet',
            'DynamicForm',
            'DynamicFormSubmission',
            'FulfillmentExport',
            'PaymentIntent',
            'PaymentOrder',
            'PublishedAd',
            'MonthlyCreditOverride',
            'RefundRequest',
            'User',
            'UserModerationEvent',
        ];

        $operatorMethods = ['ViewAny', 'View'];

        $operatorPermissions = collect($operatorResources)
            ->flatMap(fn (string $resource): array => collect($operatorMethods)
                ->map(fn (string $method): string => "{$method}:{$resource}")
                ->all())
            ->map(fn (string $permission): Permission => Permission::findOrCreate($permission, 'web'));

        $roles['operator']->syncPermissions($operatorPermissions);
        $roles['advertiser_user']->syncPermissions([]);
        $roles['delivery_user']->syncPermissions([]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
