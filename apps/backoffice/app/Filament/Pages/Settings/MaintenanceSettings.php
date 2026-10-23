<?php

namespace App\Filament\Pages\Settings;

use App\Filament\ToggleSettingsPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class MaintenanceSettings extends ToggleSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?int $navigationSort = 90;

    protected static string $group = 'maintenance';

    protected static string $translationKey = 'maintenance';
}
