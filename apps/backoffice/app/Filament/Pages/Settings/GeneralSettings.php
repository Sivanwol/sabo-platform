<?php

namespace App\Filament\Pages\Settings;

use App\Filament\SystemSettingsPage;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

/**
 * Site name, SEO and footer. Marketing contact, packages and per-page SEO have their own screens.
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
            Section::make(__('admin.pages.general_settings.general_title'))
                ->columns(2)
                ->schema([
                    TextInput::make('site_name')->label(__('admin.fields.site_name'))->required()->maxLength(120),
                    Textarea::make('site_description')->label(__('admin.fields.site_description'))->rows(3)->maxLength(300)->columnSpanFull(),
                    TextInput::make('seo_tags')->label(__('admin.fields.seo_tags'))->maxLength(300)->columnSpanFull(),
                ]),
            Section::make(__('admin.pages.general_settings.footer_title'))
                ->columns(2)
                ->schema([
                    Textarea::make('footer_text')->label(__('admin.fields.footer_text'))->rows(3)->maxLength(300)->columnSpanFull(),
                    TextInput::make('footer_link_label')->label(__('admin.fields.footer_link_label'))->maxLength(120),
                    TextInput::make('footer_link_url')->label(__('admin.fields.footer_link_url'))->url()->maxLength(255),
                ]),
        ];
    }
}
