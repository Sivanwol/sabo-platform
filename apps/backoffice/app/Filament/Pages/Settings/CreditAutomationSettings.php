<?php

namespace App\Filament\Pages\Settings;

use App\Filament\SystemSettingsPage;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;

class CreditAutomationSettings extends SystemSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 91;

    protected static string $group = 'credit_automation';

    protected static string $translationKey = 'credit_automation';

    protected function components(): array
    {
        return [
            Section::make(__('admin.pages.credit_automation.free_grant_title'))
                ->description(__('admin.pages.credit_automation.free_grant_description'))
                ->columns(2)
                ->schema([
                    Toggle::make('free_grant_enabled')->label(__('admin.fields.enabled'))->helperText(__('admin.pages.credit_automation.enabled_helper')),
                    Toggle::make('exclude_payment_problems')->label(__('admin.fields.exclude_payment_problems'))->helperText(__('admin.pages.credit_automation.payment_problem_helper')),
                    TextInput::make('free_grant_credits')->label(__('admin.fields.free_grant_credits'))->numeric()->integer()->minValue(1)->maxValue(300)->required()->suffix(__('admin.fields.credits')),
                    Select::make('free_grant_frequency')->label(__('admin.fields.frequency'))->options(self::frequencies(['monthly', 'daily', 'every_ten_minutes']))->required()->native(false),
                ]),
            Section::make(__('admin.pages.credit_automation.run_status_title'))
                ->description(__('admin.pages.credit_automation.run_status_description'))
                ->columns(2)
                ->schema([
                    Text::make(fn (): string => __('admin.pages.credit_automation.last_run_at', ['value' => $this->data['last_run_at'] ?? __('admin.values.not_run_yet')])),
                    Text::make(fn (): string => __('admin.pages.credit_automation.next_expected_run_at', ['value' => $this->data['next_expected_run_at'] ?? __('admin.values.unknown')])),
                    Text::make(fn (): string => __('admin.pages.credit_automation.last_granted_count', ['value' => (string) ($this->data['last_granted_count'] ?? 0)])),
                    Text::make(fn (): string => __('admin.pages.credit_automation.last_skipped_count', ['value' => (string) ($this->data['last_skipped_count'] ?? 0)])),
                    Text::make(fn (): string => __('admin.pages.credit_automation.last_failure', ['value' => $this->data['last_failure'] ?? __('admin.values.none')]))->columnSpanFull(),
                ]),
            Section::make(__('admin.pages.credit_automation.cleanup_title'))
                ->description(__('admin.pages.credit_automation.cleanup_description'))
                ->columns(2)
                ->schema([
                    Toggle::make('pending_cleanup_enabled')->label(__('admin.fields.enabled'))->helperText(__('admin.pages.credit_automation.cleanup_enabled_helper')),
                    TextInput::make('pending_cleanup_days')->label(__('admin.fields.pending_cleanup_days'))->numeric()->integer()->minValue(1)->maxValue(90)->required()->suffix(__('admin.fields.days')),
                    Select::make('pending_cleanup_frequency')->label(__('admin.fields.frequency'))->options(self::frequencies(['weekly', 'daily', 'every_ten_minutes']))->required()->native(false),
                ]),
        ];
    }

    /**
     * @param  list<string>  $frequencies
     * @return array<string, string>
     */
    private static function frequencies(array $frequencies): array
    {
        return collect($frequencies)->mapWithKeys(fn (string $frequency): array => [$frequency => __("admin.states.schedule_frequencies.{$frequency}")])->all();
    }
}
