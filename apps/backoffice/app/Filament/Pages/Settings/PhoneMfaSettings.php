<?php

namespace App\Filament\Pages\Settings;

use App\Filament\ToggleSettingsPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class PhoneMfaSettings extends ToggleSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?int $navigationSort = 93;

    protected static string $group = 'phone_mfa';

    protected static string $translationKey = 'phone_mfa';
}
