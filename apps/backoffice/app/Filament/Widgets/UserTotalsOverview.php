<?php

namespace App\Filament\Widgets;

use App\Grpc\DomainGateway;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Homepage cards: total users, businesses, couriers.
 */
final class UserTotalsOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $stats = app(DomainGateway::class)->userStats();

        return [
            Stat::make('סה״כ משתמשים', (string) $stats['total_users']),
            Stat::make('עסקים', (string) $stats['businesses']),
            Stat::make('שליחים', (string) $stats['couriers']),
        ];
    }
}
