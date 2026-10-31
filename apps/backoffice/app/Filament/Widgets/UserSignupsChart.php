<?php

namespace App\Filament\Widgets;

use App\Grpc\DomainGateway;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

/**
 * Homepage line chart: new signups by type over the last 7 days.
 */
final class UserSignupsChart extends ChartWidget
{
    protected ?string $heading = 'משתמשים חדשים ב־7 הימים האחרונים';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $daily = app(DomainGateway::class)->userStats()['daily'];
        $labels = [];
        $totals = [];
        $businesses = [];
        $privateCustomers = [];
        $couriers = [];

        foreach ($daily as $row) {
            $labels[] = CarbonImmutable::parse((string) $row['date'], 'Asia/Jerusalem')->format('d/m');
            $totals[] = (int) $row['total'];
            $businesses[] = (int) $row['businesses'];
            $privateCustomers[] = (int) $row['private_customers'];
            $couriers[] = (int) $row['couriers'];
        }

        return [
            'datasets' => [
                [
                    'label' => 'סה״כ נרשמים',
                    'data' => $totals,
                    'borderColor' => '#64748b',
                    'backgroundColor' => '#64748b',
                ],
                [
                    'label' => 'עסקים',
                    'data' => $businesses,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => '#f59e0b',
                ],
                [
                    'label' => 'לקוחות פרטיים',
                    'data' => $privateCustomers,
                    'borderColor' => '#10b981',
                    'backgroundColor' => '#10b981',
                ],
                [
                    'label' => 'שליחים',
                    'data' => $couriers,
                    'borderColor' => '#0ea5e9',
                    'backgroundColor' => '#0ea5e9',
                ],
            ],
            'labels' => $labels,
        ];
    }
}
