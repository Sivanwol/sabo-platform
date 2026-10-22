<?php

namespace Tests\Feature;

use App\Models\StaffUser;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    public function test_authenticated_staff_can_load_filament_dashboard(): void
    {
        $user = new StaffUser(
            id: 'user-1',
            name: 'מנהל מערכת',
            email: 'admin@example.com',
            roles: ['admin'],
        );

        $response = $this->actingAs($user)->get('/admin');

        $response->assertOk();
    }
}
