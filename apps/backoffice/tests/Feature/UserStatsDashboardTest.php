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
                        'weekly_total' => 9,
                        'businesses' => 7,
                        'private_customers' => 3,
                        'couriers' => 5,
                        'daily' => [
                            ['date' => '2026-10-17', 'total' => 1, 'businesses' => 0, 'private_customers' => 0, 'couriers' => 1],
                            ['date' => '2026-10-18', 'total' => 2, 'businesses' => 1, 'private_customers' => 1, 'couriers' => 0],
                            ['date' => '2026-10-19', 'total' => 0, 'businesses' => 0, 'private_customers' => 0, 'couriers' => 0],
                            ['date' => '2026-10-20', 'total' => 3, 'businesses' => 2, 'private_customers' => 0, 'couriers' => 1],
                            ['date' => '2026-10-21', 'total' => 1, 'businesses' => 0, 'private_customers' => 1, 'couriers' => 0],
                            ['date' => '2026-10-22', 'total' => 4, 'businesses' => 1, 'private_customers' => 1, 'couriers' => 2],
                            ['date' => '2026-10-23', 'total' => 5, 'businesses' => 3, 'private_customers' => 1, 'couriers' => 1],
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
            ->assertSee('נרשמו ב־7 הימים האחרונים')
            ->assertSee('עסקים')
            ->assertSee('לקוחות פרטיים')
            ->assertSee('שליחים')
            ->assertSee('12')
            ->assertSee('9')
            ->assertSee('7')
            ->assertSee('3')
            ->assertSee('5');

        $chart = Livewire::test(UserSignupsChart::class);
        $chart->assertSee('משתמשים חדשים ב־7 הימים האחרונים');

        $data = (new \ReflectionClass(UserSignupsChart::class))
            ->getMethod('getData')
            ->invoke($chart->instance());

        $this->assertSame('סה״כ נרשמים', $data['datasets'][0]['label']);
        $this->assertSame('עסקים', $data['datasets'][1]['label']);
        $this->assertSame('לקוחות פרטיים', $data['datasets'][2]['label']);
        $this->assertSame('שליחים', $data['datasets'][3]['label']);
        $this->assertSame([1, 2, 0, 3, 1, 4, 5], $data['datasets'][0]['data']);
        $this->assertSame([0, 1, 0, 0, 1, 1, 1], $data['datasets'][2]['data']);
        $this->assertSame(['17/10', '18/10', '19/10', '20/10', '21/10', '22/10', '23/10'], $data['labels']);

        foreach ([
            'סה״כ משתמשים',
            'נרשמו ב־7 הימים האחרונים',
            'עסקים',
            'לקוחות פרטיים',
            'שליחים',
            'משתמשים חדשים ב־7 הימים האחרונים',
            $data['datasets'][0]['label'],
            $data['datasets'][1]['label'],
            $data['datasets'][2]['label'],
            $data['datasets'][3]['label'],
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
