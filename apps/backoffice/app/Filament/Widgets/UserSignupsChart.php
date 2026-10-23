<?php

namespace App\Filament\Widgets;

use App\Grpc\DomainGateway;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

/**
 * Homepage line chart: new businesses and couriers over the last 7 days.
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
        $businesses = [];
        $couriers = [];

        foreach ($daily as $row) {
            $labels[] = CarbonImmutable::parse((string) $row['date'], 'Asia/Jerusalem')->format('d/m');
            $businesses[] = (int) $row['businesses'];
            $couriers[] = (int) $row['couriers'];
        }

        return [
            'datasets' => [
                [
                    'label' => 'עסקים',
                    'data' => $businesses,
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => '#f59e0b',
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
