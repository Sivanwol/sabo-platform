<?php

namespace App\Filament\Pages\Settings;

use App\Filament\SystemSettingsPage;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/**
 * Site contact for every marketing footer. Branding and SEO live elsewhere.
 */
class GeneralSettings extends SystemSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 80;

    protected static string $group = 'general';

    protected static string $translationKey = 'general_settings';

    protected function components(): array
    {
        return [
            Section::make(__('admin.pages.general_settings.contact_title'))
                ->columns(2)
                ->schema([
                    TextInput::make('contact_email')
                        ->label(__('admin.fields.contact_email'))
                        ->email()
                        ->maxLength(255),
                    TextInput::make('contact_phone')
                        ->label(__('admin.fields.contact_phone'))
                        ->tel()
                        ->maxLength(40),
                    TextInput::make('contact_whatsapp')
                        ->label(__('admin.fields.contact_whatsapp'))
                        ->tel()
                        ->maxLength(40),
                ]),
        ];
    }
}
