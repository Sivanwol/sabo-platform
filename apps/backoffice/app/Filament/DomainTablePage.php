<?php

namespace App\Filament;

use App\Grpc\DomainGateway;
use App\Grpc\StaffWriteGateway;
use App\Models\DomainRecord;
use App\Support\ContentErrors;
use App\Support\DomainRecords;
use App\Support\StaffAbilities;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Sabo\Contracts\PlatformException;
use UnitEnum;

/**
 * One staff table backed by a StaffResourceService resource. Subclasses name the resource,
 * its columns and (for writable tables) its form fields. No fields means read only.
 */
abstract class DomainTablePage extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.domain-table';

    /** Domain resource name, for example `cities`. Also the URL slug. */
    abstract protected static function resource(): string;

    /** Key under `admin.resources`. */
    abstract protected static function labelKey(): string;

    /** Key under `admin.navigation`. */
    abstract protected static function group(): string;

    /**
     * @return list<mixed>
     */
    abstract protected static function columns(): array;

    /**
     * Form fields for create and edit. Empty means the table is read only.
     *
     * @return list<mixed>
     */
    protected static function fields(): array
    {
        return [];
    }

    /**
     * @return list<mixed>
     */
    protected static function filters(): array
    {
        return [];
    }

    /**
     * Extra per-row actions, after edit and delete.
     *
     * @return list<Action>
     */
    protected function rowActions(): array
    {
        return [];
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return str_replace('_', '-', static::resource());
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.'.static::labelKey().'.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.'.static::group());
    }

    public function getTitle(): string
    {
        return __('admin.resources.'.static::labelKey().'.plural');
    }

    /**
     * id => label for a select, read from another domain resource (first 100 rows).
     *
     * @return array<int|string, string>
     */
    public static function options(string $resource, string $label = 'name'): array
    {
        $rows = app(DomainGateway::class)->staffResource('List', [
            'resource' => $resource,
            'records_per_page' => 100,
            'sort_column' => $label,
            'sort_direction' => 'asc',
        ])['data'] ?? [];

        return collect($rows)->mapWithKeys(fn (array $row): array => [$row['id'] => (string) ($row[$label] ?? $row['id'])])->all();
    }

    /**
     * Whether this staff member may write. The domain enforces the same rule.
     */
    protected static function canWrite(): bool
    {
        return static::fields() !== [] && StaffAbilities::canWriteContent();
    }

    public function table(Table $table): Table
    {
        $table
            ->records(DomainRecords::source(static::resource()))
            ->columns(static::columns())
            ->filters(static::filters())
            ->searchable();

        $actions = [];
        if (static::canWrite()) {
            $table->headerActions([
                Action::make('create')
                    ->label('הוספה')
                    ->schema(static::fields())
                    ->action(fn (array $data) => $this->write(fn () => app(StaffWriteGateway::class)->save(static::resource(), $data))),
            ]);
            $actions = [
                Action::make('edit')
                    ->label('עריכה')
                    ->schema(static::fields())
                    ->fillForm(fn (DomainRecord $record): array => $record->getAttributes())
                    ->action(fn (array $data, DomainRecord $record) => $this->write(fn () => app(StaffWriteGateway::class)->save(static::resource(), $data, (string) $record->getKey()))),
                Action::make('delete')
                    ->label('מחיקה')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (DomainRecord $record) => $this->write(fn () => app(StaffWriteGateway::class)->delete(static::resource(), (string) $record->getKey()))),
            ];
        }

        return $table->recordActions([...$actions, ...$this->rowActions()]);
    }

    /**
     * Run a write and show the result. A domain refusal becomes a Hebrew notification.
     */
    protected function write(callable $write, string $done = 'נשמר'): void
    {
        try {
            $write();
        } catch (PlatformException $e) {
            Notification::make()->danger()->title(ContentErrors::message($e))->send();

            return;
        }

        Notification::make()->success()->title($done)->send();
    }
}
