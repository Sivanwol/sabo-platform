<?php

namespace App\Filament\Pages;

use App\Grpc\DomainGateway;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Exceptions\ValidationFailed;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ChangePassword extends Page
{
    /** @var array<string, mixed>|null */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $slug = 'change-password';

    protected static ?int $navigationSort = 99;

    protected static string|UnitEnum|null $navigationGroup = 'system';

    protected string $view = 'filament.pages.change-password';

    public function mount(): void
    {
        $this->form->fill([]);
    }

    public static function getNavigationLabel(): string
    {
        return __('auth.change_password');
    }

    public function getTitle(): string|Htmlable
    {
        return __('auth.change_password');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.system');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('current_password')
                    ->label(__('auth.current_password'))
                    ->password()
                    ->required(),
                TextInput::make('password')
                    ->label(__('auth.new_password'))
                    ->password()
                    ->required()
                    ->minLength(8),
                TextInput::make('password_confirmation')
                    ->label(__('auth.confirm_password'))
                    ->password()
                    ->required()
                    ->same('password'),
            ])
            ->statePath('data');
    }

    public function save(DomainGateway $domain): void
    {
        $state = $this->form->getState();

        try {
            $domain->changePassword(
                (string) $state['current_password'],
                (string) $state['password'],
                (string) $state['password_confirmation'],
            );
        } catch (Forbidden|ProviderFailed|ValidationFailed) {
            Notification::make()
                ->title(__('auth.failed'))
                ->danger()
                ->send();

            return;
        }

        $this->form->fill([]);
        Notification::make()
            ->title(__('auth.change_password_success'))
            ->success()
            ->send();
    }
}
