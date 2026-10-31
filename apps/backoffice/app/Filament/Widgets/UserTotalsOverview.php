<?php

namespace App\Filament\Widgets;

use App\Grpc\DomainGateway;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Homepage cards: totals by user type and last-7-day signups.
 */
final class UserTotalsOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $stats = app(DomainGateway::class)->userStats();

        return [
            Stat::make('סה״כ משתמשים', (string) $stats['total_users']),
            Stat::make('נרשמו ב־7 הימים האחרונים', (string) $stats['weekly_total']),
            Stat::make('עסקים', (string) $stats['businesses']),
            Stat::make('לקוחות פרטיים', (string) $stats['private_customers']),
            Stat::make('שליחים', (string) $stats['couriers']),
        ];
    }
}
