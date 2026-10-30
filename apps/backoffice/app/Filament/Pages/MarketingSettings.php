<?php

namespace App\Filament\Pages;

use App\Enums\BillingPeriod;
use App\Grpc\DomainGateway;
use App\Grpc\MarketingWriteGateway;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class MarketingSettings extends Page
{
    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 39;

    protected static string|UnitEnum|null $navigationGroup = 'שיווק';

    protected string $view = 'filament.pages.marketing-settings';

    public function mount(DomainGateway $domain): void
    {
        $this->form->fill($domain->getHomeSettings());
    }

    public static function getNavigationLabel(): string
    {
        return 'הגדרות שיווק';
    }

    public function getTitle(): string|Htmlable
    {
        return 'הגדרות שיווק';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('קרוסלה')
                    ->columns(2)
                    ->schema([
                        Select::make('carousel_interval_seconds')
                            ->label('מרווח קרוסלה (שניות)')
                            ->options([
                                15 => '15',
                                20 => '20',
                                40 => '40',
                            ])
                            ->required(),
                    ]),
                Section::make('חבילות — שליח')
                    ->schema([
                        Repeater::make('courier_packages')
                            ->label('חבילות שליח')
                            ->schema($this->packageFields())
                            ->itemLabel(self::packageItemLabel(...))
                            ->collapsed()
                            ->columnSpanFull(),
                    ]),
                Section::make('חבילות — לקוח')
                    ->schema([
                        Repeater::make('customer_packages')
                            ->label('חבילות לקוח')
                            ->schema($this->packageFields())
                            ->itemLabel(self::packageItemLabel(...))
                            ->collapsed()
                            ->columnSpanFull(),
                    ]),
                Section::make('מקטע חבילות')
                    ->columns(2)
                    ->schema([
                        TextInput::make('packages_section.heading')
                            ->label('כותרת')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('packages_section.subheading')
                            ->label('כותרת משנה')
                            ->required()
                            ->maxLength(160),
                        TextInput::make('packages_section.vat_note')
                            ->label('הערת מע״מ')
                            ->required()
                            ->maxLength(120),
                        Select::make('packages_section.default_period')
                            ->label('תקופת ברירת מחדל')
                            ->options(BillingPeriod::options())
                            ->required(),
                        TextInput::make('packages_section.monthly_label')
                            ->label('תווית חודשי')
                            ->required()
                            ->maxLength(40),
                        TextInput::make('packages_section.yearly_label')
                            ->label('תווית שנתי')
                            ->required()
                            ->maxLength(40),
                    ]),
                Section::make('המלצת חבילה')
                    ->columns(2)
                    ->schema([
                        TextInput::make('package_recommendation.label')
                            ->label('תווית')
                            ->maxLength(120),
                        TextInput::make('package_recommendation.min_ils')
                            ->label('מינימום (₪)')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('package_recommendation.max_ils')
                            ->label('מקסימום (₪)')
                            ->numeric()
                            ->minValue(0),
                        Textarea::make('package_recommendation.disclaimer')
                            ->label('הבהרה')
                            ->rows(3)
                            ->maxLength(400)
                            ->columnSpanFull(),
                    ]),
                Section::make('מבצע השקה')
                    ->columns(2)
                    ->schema([
                        Toggle::make('promo.enabled')
                            ->label('פעיל')
                            ->default(false),
                        Select::make('promo.period')
                            ->label('תקופה')
                            ->options([
                                'monthly' => 'חודשי',
                                'yearly' => 'שנתי',
                                'both' => 'שניהם',
                            ])
                            ->required(),
                        TextInput::make('promo.title')
                            ->label('כותרת')
                            ->maxLength(160)
                            ->columnSpanFull(),
                        TextInput::make('promo.subtitle')
                            ->label('כותרת משנה')
                            ->maxLength(200)
                            ->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * Repeater row heading: the package title, or a Hebrew placeholder while it is empty.
     *
     * @param  array<string, mixed>  $state
     */
    public static function packageItemLabel(array $state): string
    {
        return filled($state['title'] ?? null) ? (string) $state['title'] : 'חבילה חדשה';
    }

    /**
     * @return array<int, Fieldset|TagsInput|TextInput|Toggle>
     */
    private function packageFields(): array
    {
        return [
            TextInput::make('title')
                ->label('שם החבילה')
                ->required()
                ->maxLength(120),
            TextInput::make('subtitle')
                ->label('כותרת משנה')
                ->maxLength(160),
            Toggle::make('featured')
                ->label('מודגש')
                ->default(false),
            TextInput::make('badge_label')
                ->label('תג')
                ->maxLength(40),
            TextInput::make('cta_label')
                ->label('כפתור')
                ->maxLength(80),
            TagsInput::make('features')
                ->label('תכונות')
                ->placeholder('הוסיפו תכונה')
                ->default([])
                ->columnSpanFull(),
            TextInput::make('details_label')
                ->label('תווית קישור לפירוט')
                ->maxLength(80)
                ->placeholder('לפירוט המלא'),
            TextInput::make('details_url')
                ->label('קישור לפירוט')
                ->url()
                ->maxLength(500),
            ...collect(BillingPeriod::cases())
                ->map(fn (BillingPeriod $period): Fieldset => Fieldset::make($period->label())
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make("pricing.{$period->value}.price_ils")
                            ->label('מחיר מקורי (₪)')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make("pricing.{$period->value}.discount_percent")
                            ->label('הנחה (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100),
                        TextInput::make("pricing.{$period->value}.period_label")
                            ->label('תווית תקופה')
                            ->maxLength(40),
                        TextInput::make("pricing.{$period->value}.price_note")
                            ->label('הערת מחיר')
                            ->maxLength(80),
                    ]))
                ->all(),
        ];
    }

    public function save(MarketingWriteGateway $writer, DomainGateway $domain): void
    {
        $state = $this->form->getState();
        $writer->upsertHomeSettings($state);
        $this->form->fill($domain->getHomeSettings());

        Notification::make()
            ->success()
            ->title('נשמר')
            ->send();
    }
}
