<?php

namespace Tests\Feature;

use App\Filament\Widgets\UserSignupsChart;
use App\Filament\Widgets\UserTotalsOverview;
use App\Grpc\DomainGateway;
use App\Models\StaffUser;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class UserStatsDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $domain = new class('domain:9001') extends DomainClient
        {
            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                if ($service === 'StaffDashboardService' && $rpc === 'GetUserStats') {
                    return [
                        'total_users' => 12,
                        'businesses' => 7,
                        'couriers' => 5,
                        'daily' => [
                            ['date' => '2026-10-17', 'businesses' => 0, 'couriers' => 1],
                            ['date' => '2026-10-18', 'businesses' => 1, 'couriers' => 0],
                            ['date' => '2026-10-19', 'businesses' => 0, 'couriers' => 0],
                            ['date' => '2026-10-20', 'businesses' => 2, 'couriers' => 1],
                            ['date' => '2026-10-21', 'businesses' => 0, 'couriers' => 0],
                            ['date' => '2026-10-22', 'businesses' => 1, 'couriers' => 2],
                            ['date' => '2026-10-23', 'businesses' => 3, 'couriers' => 1],
                        ],
                    ];
                }

                return [];
            }
        };

        $this->app->instance(DomainGateway::class, new DomainGateway(domain: $domain));
    }

    public function test_dashboard_renders_hebrew_user_stats_widgets(): void
    {
        $user = new StaffUser(
            id: 'user-1',
            name: 'מנהל',
            email: 'admin@example.com',
            roles: ['admin'],
        );

        $this->actingAs($user);

        Livewire::test(UserTotalsOverview::class)
            ->assertSee('סה״כ משתמשים')
            ->assertSee('עסקים')
            ->assertSee('שליחים')
            ->assertSee('12')
            ->assertSee('7')
            ->assertSee('5');

        $chart = Livewire::test(UserSignupsChart::class);
        $chart->assertSee('משתמשים חדשים ב־7 הימים האחרונים');

        $data = (new \ReflectionClass(UserSignupsChart::class))
            ->getMethod('getData')
            ->invoke($chart->instance());

        $this->assertSame('עסקים', $data['datasets'][0]['label']);
        $this->assertSame('שליחים', $data['datasets'][1]['label']);
        $this->assertSame(['17/10', '18/10', '19/10', '20/10', '21/10', '22/10', '23/10'], $data['labels']);

        foreach ([
            'סה״כ משתמשים',
            'עסקים',
            'שליחים',
            'משתמשים חדשים ב־7 הימים האחרונים',
            $data['datasets'][0]['label'],
            $data['datasets'][1]['label'],
        ] as $label) {
            $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/u', $label);
        }
    }

    public function test_dashboard_page_uses_hebrew_home_title_and_brand(): void
    {
        $user = new StaffUser(
            id: 'user-1',
            name: 'מנהל',
            email: 'admin@example.com',
            roles: ['admin'],
        );

        $response = $this->actingAs($user)->get('/admin');

        $response->assertOk();
        $response->assertSee('בית', false);
        $response->assertSee('ניהול סאבו', false);
        $response->assertDontSee('Filament Info', false);
        $response->assertDontSee('Welcome', false);
    }
}
