<?php

namespace Sabo\Contracts\Tests;

use PHPUnit\Framework\TestCase;
use Sabo\Contracts\Staff\StaffRoleHierarchy;

class StaffRoleHierarchyTest extends TestCase
{
    public function test_operator_cannot_mutate_or_create(): void
    {
        $h = new StaffRoleHierarchy;

        $this->assertTrue($h->canViewStaffContext(['operator']));
        $this->assertFalse($h->canCreateUsers(['operator']));
        $this->assertFalse($h->canMutateAds(['operator']));
        $this->assertFalse($h->canMutate(['operator'], ['delivery_user'], false));
        $this->assertFalse($h->canAssignRole(['operator'], 'delivery_user'));
    }

    public function test_admin_manages_lower_roles_only(): void
    {
        $h = new StaffRoleHierarchy;

        $this->assertTrue($h->canMutate(['admin'], ['operator'], false));
        $this->assertTrue($h->canMutate(['admin'], ['delivery_user'], false));
        $this->assertFalse($h->canMutate(['admin'], ['admin'], false));
        $this->assertFalse($h->canMutate(['admin'], ['super_admin'], false));
        $this->assertFalse($h->canMutate(['admin'], ['delivery_user'], true));
        $this->assertFalse($h->canAssignRole(['admin'], 'super_admin'));
        $this->assertFalse($h->canAssignRole(['admin'], 'admin'));
        $this->assertTrue($h->canAssignRole(['admin'], 'operator'));
        $this->assertSame(
            ['operator', 'advertiser_user', 'delivery_user'],
            $h->assignableRoles(['admin']),
        );
    }

    public function test_super_admin_never_assigns_or_acts_on_super_admin(): void
    {
        $h = new StaffRoleHierarchy;

        $this->assertFalse($h->canAssignRole(['super_admin'], 'super_admin'));
        $this->assertFalse($h->canMutate(['super_admin'], ['super_admin'], false));
        $this->assertTrue($h->canMutate(['super_admin'], ['admin'], false));
        $this->assertNotContains('super_admin', $h->assignableRoles(['super_admin']));
    }
}
