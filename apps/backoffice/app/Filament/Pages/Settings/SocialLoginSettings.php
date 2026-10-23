<?php

namespace App\Filament\Pages\Settings;

use App\Filament\ToggleSettingsPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class SocialLoginSettings extends ToggleSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 92;

    protected static string $group = 'social_login';

    protected static string $translationKey = 'social_login';
}
