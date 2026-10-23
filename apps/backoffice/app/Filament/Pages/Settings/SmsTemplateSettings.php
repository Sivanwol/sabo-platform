<?php

namespace App\Filament\Pages\Settings;

use App\Filament\SystemSettingsPage;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class SmsTemplateSettings extends SystemSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 95;

    protected static string $group = 'sms_templates';

    protected static string $translationKey = 'sms_templates';

    protected function components(): array
    {
        return [
            Section::make(__('admin.pages.sms_templates.panel_title'))
                ->description(__('admin.pages.sms_templates.panel_description'))
                ->schema([
                    Textarea::make('registration_code')
                        ->label(__('admin.fields.registration_code'))
                        ->helperText(__('admin.pages.sms_templates.tags_helper'))
                        ->rows(3)
                        ->required()
                        ->maxLength(500)
                        ->columnSpanFull(),
                ]),
        ];
    }
}
