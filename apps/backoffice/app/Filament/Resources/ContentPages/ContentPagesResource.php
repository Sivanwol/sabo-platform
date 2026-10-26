<?php

namespace App\Filament\Resources\ContentPages;

use App\Filament\Resources\ContentPages\Pages\CreateContentPage;
use App\Filament\Resources\ContentPages\Pages\EditContentPage;
use App\Filament\Resources\ContentPages\Pages\ListContentPages;
use App\Filament\Resources\ContentPages\Schemas\ContentPageForm;
use App\Filament\Resources\ContentPages\Tables\ContentPagesTable;
use App\Grpc\DomainGateway;
use App\Models\ContentPageRecord;
use App\Support\StaffAbilities;
use BackedEnum;
use Closure;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * CMS pages built with the Puck editor. Rows come from the domain (StaffContentService), never Eloquent.
 */
class ContentPagesResource extends Resource
{
    protected static ?string $model = ContentPageRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 10;

    protected static bool $isGloballySearchable = false;

    public static function getModelLabel(): string
    {
        return __('admin.resources.content_page.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.content_page.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.content_page.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.content');
    }

    public static function canCreate(): bool
    {
        return StaffAbilities::canWriteContent();
    }

    public static function canEdit($record): bool
    {
        return StaffAbilities::canWriteContent();
    }

    public static function canDelete($record): bool
    {
        return StaffAbilities::canWriteContent();
    }

    public static function form(Schema $schema): Schema
    {
        return ContentPageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContentPagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContentPages::route('/'),
            'create' => CreateContentPage::route('/create'),
            'edit' => EditContentPage::route('/{record}/edit'),
        ];
    }

    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        $row = app(DomainGateway::class)->findContentPage((string) $key);

        return $row === null ? null : ContentPageRecord::fromRow($row);
    }

    /**
     * Platform draft URL. `view` is read-only for 30 minutes, `edit` opens the live editor for 2 hours.
     *
     * @param  'view'|'edit'  $mode
     */
    public static function platformDraftUrl(string $id, string $mode): string
    {
        $token = app(DomainGateway::class)->mintContentPreviewToken($id, $mode)['token'];

        return rtrim((string) config('services.platform.url'), '/').'/preview/content/'.rawurlencode($token);
    }

    /** Guest URL for a published page: `{PLATFORM_PUBLIC_URL}/{slug}` — no editor chrome. */
    public static function platformPublicUrl(string $slug): string
    {
        $slug = trim($slug, '/');

        return rtrim((string) config('services.platform.url'), '/').'/'.rawurlencode($slug);
    }

    /**
     * Pages load through domain gRPC, never Eloquent.
     *
     * @return Builder<ContentPageRecord>
     */
    public static function getEloquentQuery(): Builder
    {
        throw new \RuntimeException('Content pages load through domain gRPC');
    }
}
