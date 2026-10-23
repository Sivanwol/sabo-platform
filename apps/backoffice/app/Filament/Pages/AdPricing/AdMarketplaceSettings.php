<?php

namespace App\Filament\Pages\AdPricing;

use App\Enums\AdTypeKind;
use App\Filament\DomainTablePage;
use App\Grpc\MarketplaceWriteGateway;
use App\Support\ContentErrors;
use App\Support\StaffAbilities;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Sabo\Contracts\PlatformException;
use UnitEnum;

/**
 * Marketplace lifecycle, applicant pool and pricing settings, plus a credit price simulator.
 *
 * @property-read Schema $form
 */
class AdMarketplaceSettings extends Page
{
    /** Scalar settings the form edits. The domain keeps the credit maps as they are. */
    private const FIELDS = [
        'lifecycle_title' => ['lifetime_days' => 1, 'max_extensions' => 0, 'extend_warn_hours' => 1],
        'pool_title' => [
            'applicant_initial_visible' => 1, 'applicant_max_viewable' => 1, 'applicant_window_days' => 1,
            'buy_more_applicant_count' => 1, 'buy_more_applicant_credits' => 0,
            'buy_more_window_days_count' => 1, 'buy_more_window_days_credits' => 0,
        ],
        'pricing_title' => [
            'credit_to_ils_rate' => 1, 'vat_percent' => 0, 'default_city_credits' => 0, 'extra_destination_credits' => 0,
            'extra_pickup_credits' => 0, 'included_deliveries' => 0, 'extra_delivery_package_count' => 1, 'extra_delivery_package_credits' => 0,
        ],
    ];

    /** Hebrew name per quote component. */
    public const COMPONENTS = [
        'ad_type_base' => 'בסיס לפי סוג מודעה',
        'pickup_cities' => 'איסופים',
        'dropoff_cities' => 'מסירות',
        'vehicle_addon' => 'כלי רכב יקר ביותר',
        'extra_pickups' => 'איסופים נוספים',
        'extra_destinations' => 'יעדים נוספים',
        'delivery_packages' => 'חבילות משלוחים נוספות',
    ];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var array{total: int, total_ils: float, components: array<string, int>}|null
     */
    public ?array $simulation = null;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.ad-marketplace-settings';

    public function mount(MarketplaceWriteGateway $gateway): void
    {
        $this->form->fill([
            ...$gateway->settings(),
            'simulation_kind' => AdTypeKind::SingleDelivery->value,
            'simulation_pickup_city_id' => null,
            'simulation_dropoff_city_id' => null,
        ]);
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return 'ad-marketplace-settings';
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.marketplace_settings.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.ad_pricing');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.pages.marketplace_settings.title');
    }

    public function canWrite(): bool
    {
        return StaffAbilities::canWriteContent();
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];
        foreach (self::FIELDS as $title => $fields) {
            $sections[] = Section::make(__("admin.pages.marketplace_settings.{$title}"))
                ->columns(3)
                ->disabled(! $this->canWrite())
                ->schema(array_map(
                    fn (string $name, int $min): TextInput => TextInput::make($name)->label(__("admin.fields.{$name}"))->numeric()->required()->minValue($min),
                    array_keys($fields),
                    $fields,
                ));
        }

        $sections[] = Section::make(__('admin.pages.marketplace_settings.simulation_title'))
            ->columns(3)
            ->schema([
                Select::make('simulation_kind')
                    ->label(__('admin.pages.marketplace_settings.simulation_kind'))
                    ->options(AdTypeKind::options())
                    ->required(),
                Select::make('simulation_pickup_city_id')
                    ->label(__('admin.pages.marketplace_settings.simulation_pickup_city'))
                    ->options(fn (): array => DomainTablePage::options('cities'))
                    ->searchable(),
                Select::make('simulation_dropoff_city_id')
                    ->label(__('admin.pages.marketplace_settings.simulation_dropoff_city'))
                    ->options(fn (): array => DomainTablePage::options('cities'))
                    ->searchable(),
            ]);

        return $schema->components($sections)->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('simulate')
                ->label(__('admin.actions.simulate'))
                ->action('simulate'),
        ];
    }

    public function save(MarketplaceWriteGateway $gateway): void
    {
        if (! $this->canWrite()) {
            Notification::make()->danger()->title('אין הרשאה לבצע את הפעולה.')->send();

            return;
        }

        $values = collect($this->form->getState())
            ->except(['simulation_kind', 'simulation_pickup_city_id', 'simulation_dropoff_city_id'])
            ->map(fn (mixed $value): int => (int) $value)
            ->all();

        try {
            $gateway->saveSettings($values);
        } catch (PlatformException $e) {
            Notification::make()->danger()->title(ContentErrors::message($e))->send();

            return;
        }

        Notification::make()->success()->title(__('admin.pages.marketplace_settings.saved'))->send();
    }

    public function simulate(MarketplaceWriteGateway $gateway): void
    {
        $state = $this->form->getState();
        $city = fn (string $key): array => filled($state[$key] ?? null) ? [(int) $state[$key]] : [];

        try {
            $this->simulation = $gateway->simulate(
                (string) $state['simulation_kind'],
                $city('simulation_pickup_city_id'),
                $city('simulation_dropoff_city_id'),
            );
        } catch (PlatformException $e) {
            Notification::make()->danger()->title(ContentErrors::message($e))->send();
        }
    }
}
