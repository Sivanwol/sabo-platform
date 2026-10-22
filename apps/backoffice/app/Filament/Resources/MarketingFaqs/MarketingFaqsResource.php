<?php

namespace App\Filament\Resources\MarketingFaqs;

use App\Filament\Resources\MarketingFaqs\Pages\CreateMarketingFaq;
use App\Filament\Resources\MarketingFaqs\Pages\EditMarketingFaq;
use App\Filament\Resources\MarketingFaqs\Pages\ListMarketingFaqs;
use App\Filament\Resources\MarketingFaqs\Schemas\MarketingFaqForm;
use App\Filament\Resources\MarketingFaqs\Tables\MarketingFaqsTable;
use App\Grpc\DomainGateway;
use App\Models\MarketingFaqRecord;
use BackedEnum;
use Closure;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MarketingFaqsResource extends Resource
{
    protected static ?string $model = MarketingFaqRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?string $recordTitleAttribute = 'question';

    protected static ?int $navigationSort = 40;

    protected static bool $isGloballySearchable = false;

    protected static string|UnitEnum|null $navigationGroup = 'שיווק';

    public static function getModelLabel(): string
    {
        return 'שאלה נפוצה';
    }

    public static function getPluralModelLabel(): string
    {
        return 'שאלות נפוצות';
    }

    public static function getNavigationLabel(): string
    {
        return 'שאלות נפוצות';
    }

    public static function form(Schema $schema): Schema
    {
        return MarketingFaqForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MarketingFaqsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketingFaqs::route('/'),
            'create' => CreateMarketingFaq::route('/create'),
            'edit' => EditMarketingFaq::route('/{record}/edit'),
        ];
    }

    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        $row = app(DomainGateway::class)->findFaq((string) $key);

        return $row === null ? null : MarketingFaqRecord::fromRow($row);
    }

    /**
     * FAQs load through domain gRPC, never Eloquent.
     *
     * @return Builder<MarketingFaqRecord>
     */
    public static function getEloquentQuery(): Builder
    {
        throw new \RuntimeException('Marketing FAQs load through domain gRPC');
    }
}
