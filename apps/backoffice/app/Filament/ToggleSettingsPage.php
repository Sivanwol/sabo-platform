<?php

namespace App\Filament;

use Filament\Forms\Components\Toggle;

/**
 * A settings group that is one on/off switch.
 */
abstract class ToggleSettingsPage extends SystemSettingsPage
{
    protected function components(): array
    {
        return [
            Toggle::make('enabled')
                ->label(__('admin.pages.'.static::$translationKey.'.enabled_label'))
                ->helperText(__('admin.pages.'.static::$translationKey.'.enabled_helper')),
        ];
    }
}
