<?php

namespace App\Filament\Resources\MonthlyCreditOverrides;

use App\Filament\DomainResource;
use App\Filament\Resources\MonthlyCreditOverrides\Pages\ManageMonthlyCreditOverrides;
use App\Grpc\DomainGateway;
use App\Models\DomainRecord;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * Per-user exceptions to the monthly free-credit grant. Operators read; admins write.
 */
class MonthlyCreditOverridesResource extends DomainResource
{
    protected static string $domain = 'monthly_credit_overrides';

    protected static string $labelKey = 'monthly_credit_override';

    protected static string $groupKey = 'system';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            // One override per user, so the user is fixed after creation.
            Select::make('user_id')
                ->label(__('admin.fields.user'))
                ->searchable()
                ->getSearchResultsUsing(fn (string $search): array => collect(app(DomainGateway::class)->staffResource('List', ['resource' => 'users', 'search' => $search, 'records_per_page' => 20])['data'] ?? [])
                    ->mapWithKeys(fn (array $user): array => [(string) $user['id'] => trim(($user['email'] ?? '').' '.($user['name'] ?? ''))])
                    ->all())
                ->getOptionLabelUsing(fn (string $value): string => (string) (app(DomainGateway::class)->staffResource('Get', ['resource' => 'users', 'id' => $value])['data']['email'] ?? $value))
                ->disabled(fn (?DomainRecord $record): bool => $record !== null)
                ->required(),
            Toggle::make('is_excluded')->label(__('admin.fields.is_excluded'))->helperText(__('admin.helpers.monthly_credit_excluded')),
            TextInput::make('credits')->label(__('admin.fields.custom_monthly_credits'))->helperText(__('admin.helpers.monthly_credit_custom_credits'))->numeric()->integer()->minValue(0)->maxValue(10000),
            TextInput::make('reason')->label(__('admin.fields.reason'))->maxLength(255),
            DateTimePicker::make('starts_at')->label(__('admin.fields.starts_at')),
            DateTimePicker::make('ends_at')->label(__('admin.fields.expires_at')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->searchable()
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user_email')->label(__('admin.fields.email')),
                TextColumn::make('user_phone')->label(__('admin.fields.phone')),
                IconColumn::make('is_excluded')->label(__('admin.fields.is_excluded'))->boolean(),
                TextColumn::make('credits')->label(__('admin.fields.credits'))->placeholder(__('admin.values.default'))->numeric()->sortable(),
                TextColumn::make('reason')->label(__('admin.fields.reason'))->limit(40),
                TextColumn::make('starts_at')->label(__('admin.fields.starts_at'))->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('ends_at')->label(__('admin.fields.expires_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([TernaryFilter::make('is_excluded')->label(__('admin.fields.is_excluded'))])
            ->recordActions(static::rowActions());
    }

    public static function getPages(): array
    {
        return ['index' => ManageMonthlyCreditOverrides::route('/')];
    }
}
