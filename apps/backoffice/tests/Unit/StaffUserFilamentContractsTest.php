<?php

namespace Tests\Unit;

use App\Models\StaffUser;
use Filament\Facades\Filament;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Tests\TestCase;

class StaffUserFilamentContractsTest extends TestCase
{
    public function test_staff_user_exposes_filament_name_and_avatar_contracts(): void
    {
        $user = new StaffUser(
            id: 'user-1',
            name: 'מנהל מערכת',
            email: 'admin@example.com',
            roles: ['admin'],
        );

        $this->assertInstanceOf(HasName::class, $user);
        $this->assertInstanceOf(HasAvatar::class, $user);
        $this->assertSame('מנהל מערכת', $user->getFilamentName());
        $this->assertNull($user->getFilamentAvatarUrl());
        $this->assertSame('מנהל מערכת', Filament::getUserName($user));
        $this->assertNotSame('', Filament::getUserAvatarUrl($user));
        $this->assertSame('user-1', $user->getKey());
        $this->assertSame('user-1', $user->getRouteKey());
    }
}
