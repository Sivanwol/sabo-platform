<?php

namespace App\Filament\Resources\CreditWallets;

use App\Filament\DomainResource;
use App\Filament\Resources\CreditWallets\Pages\ManageCreditWallets;
use App\Grpc\PaymentsWriteGateway;
use App\Support\DomainRecords;
use App\Support\StaffAbilities;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CreditWalletsResource extends DomainResource
{
    protected static string $domain = 'credit_wallets';

    protected static string $labelKey = 'credit_wallet';

    protected static string $groupKey = 'payments';

    protected static bool $writable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static ?int $navigationSort = 40;

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->columns([
                TextColumn::make('advertiser_name')->label(__('admin.fields.advertiser_profile')),
                TextColumn::make('advertiser_email')->label(__('admin.fields.email')),
                TextColumn::make('balance_credits')->label(__('admin.fields.balance_credits'))->numeric()->sortable(),
                TextColumn::make('updated_at')->label(__('admin.fields.updated_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->recordActions([
                Action::make('adjust_credits')
                    ->label(__('admin.actions.adjust_credits'))
                    ->visible(fn (): bool => StaffAbilities::canWrite())
                    ->modalHeading(__('admin.messages.adjust_credits_heading'))
                    ->modalDescription(__('admin.messages.adjust_credits_description'))
                    ->schema([
                        Select::make('type')->label(__('admin.fields.type'))->options([
                            'admin_adjustment' => __('admin.states.credit_ledger_types.admin_adjustment'),
                            'admin_refund' => __('admin.states.credit_ledger_types.admin_refund'),
                        ])->default('admin_adjustment')->required(),
                        TextInput::make('credits_delta')->label(__('admin.fields.credits_delta'))->helperText(__('admin.messages.adjust_credits_delta_help'))->numeric()->integer()->required()->notIn([0]),
                        Textarea::make('description')->label(__('admin.fields.description'))->required()->maxLength(500),
                    ])
                    ->action(function (array $data, $record, Action $action): void {
                        static::guard($action, fn (): array => app(PaymentsWriteGateway::class)->adjustCredits((string) $record->getKey(), (string) $data['type'], (int) $data['credits_delta'], (string) $data['description']));

                        Notification::make()->success()->title(__('admin.messages.adjust_credits_saved'))->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCreditWallets::route('/')];
    }
}
