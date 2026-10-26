<?php

namespace App\Filament;

use App\Grpc\DomainGateway;
use App\Grpc\SystemWriteGateway;
use App\Support\StaffAbilities;
use App\Support\StaffErrors;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Sabo\Contracts\PlatformException;
use UnitEnum;

/**
 * One settings group stored on the domain (StaffSystemService Get/UpsertSettings).
 * Every staff role can read; only admin and above can save, and the domain enforces it.
 *
 * @property-read Schema $form
 */
abstract class SystemSettingsPage extends Page
{
    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = null;

    /** Settings group name on the domain. */
    protected static string $group;

    /** Key under admin.pages for navigation, title and subheading. */
    protected static string $translationKey;

    protected string $view = 'filament.pages.system-settings';

    /**
     * @return array<int, Component>
     */
    abstract protected function components(): array;

    public function mount(): void
    {
        $this->form->fill(app(DomainGateway::class)->settings(static::$group));
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.'.static::$translationKey.'.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.system');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.pages.'.static::$translationKey.'.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('admin.pages.'.static::$translationKey.'.subheading');
    }

    public function canSave(): bool
    {
        return StaffAbilities::canWrite();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components($this->components())
            ->disabled(! $this->canSave())
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless($this->canSave(), 403);

        try {
            $this->form->fill(app(SystemWriteGateway::class)->saveSettings(static::$group, $this->form->getState()));
        } catch (PlatformException $e) {
            Notification::make()->danger()->title(StaffErrors::message($e))->send();

            return;
        }

        Notification::make()->success()->title(__('admin.messages.settings_saved'))->send();
    }
}
