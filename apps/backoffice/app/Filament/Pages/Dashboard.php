<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/**
 * Staff homepage. Title stays Hebrew "בית".
 */
final class Dashboard extends BaseDashboard
{
    public function getTitle(): string
    {
        return 'בית';
    }

    public static function getNavigationLabel(): string
    {
        return 'בית';
    }
}
