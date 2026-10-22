<?php

namespace App\Filament\Resources\MarketingRecommendations;

use App\Filament\Resources\MarketingRecommendations\Pages\CreateMarketingRecommendation;
use App\Filament\Resources\MarketingRecommendations\Pages\EditMarketingRecommendation;
use App\Filament\Resources\MarketingRecommendations\Pages\ListMarketingRecommendations;
use App\Filament\Resources\MarketingRecommendations\Schemas\MarketingRecommendationForm;
use App\Filament\Resources\MarketingRecommendations\Tables\MarketingRecommendationsTable;
use App\Grpc\DomainGateway;
use App\Models\MarketingRecommendationRecord;
use BackedEnum;
use Closure;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MarketingRecommendationsResource extends Resource
{
    protected static ?string $model = MarketingRecommendationRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static ?string $recordTitleAttribute = 'body';

    protected static ?int $navigationSort = 41;

    protected static bool $isGloballySearchable = false;

    protected static string|UnitEnum|null $navigationGroup = 'שיווק';

    public static function getModelLabel(): string
    {
        return 'המלצה';
    }

    public static function getPluralModelLabel(): string
    {
        return 'המלצות';
    }

    public static function getNavigationLabel(): string
    {
        return 'המלצות';
    }

    public static function form(Schema $schema): Schema
    {
        return MarketingRecommendationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MarketingRecommendationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketingRecommendations::route('/'),
            'create' => CreateMarketingRecommendation::route('/create'),
            'edit' => EditMarketingRecommendation::route('/{record}/edit'),
        ];
    }

    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        $row = app(DomainGateway::class)->findRecommendation((string) $key);

        return $row === null ? null : MarketingRecommendationRecord::fromRow($row);
    }

    /**
     * Recommendations load through domain gRPC, never Eloquent.
     *
     * @return Builder<MarketingRecommendationRecord>
     */
    public static function getEloquentQuery(): Builder
    {
        throw new \RuntimeException('Marketing recommendations load through domain gRPC');
    }
}
