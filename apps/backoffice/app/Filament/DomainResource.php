<?php

namespace App\Filament;

use App\Grpc\StaffWriteGateway;
use App\Models\DomainRecord;
use App\Support\StaffAbilities;
use App\Support\StaffErrors;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Lang;
use Sabo\Contracts\PlatformException;
use UnitEnum;

/**
 * A staff screen over one StaffResourceService resource. Rows are DomainRecord, never Eloquent.
 * Subclasses set the statics and define form() and table(); the page is a ManageDomainRecords.
 */
abstract class DomainResource extends Resource
{
    protected static ?string $model = DomainRecord::class;

    protected static bool $isGloballySearchable = false;

    /** Resource name on the domain, for example credit_packages. */
    protected static string $domain;

    /** Key under admin.resources, for example credit_package. */
    protected static string $labelKey;

    /** Key under admin.navigation. */
    protected static string $groupKey;

    /** False for read-only domain resources. */
    protected static bool $writable = true;

    public static function domain(): string
    {
        return static::$domain;
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.'.static::$labelKey.'.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.'.static::$labelKey.'.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.'.static::$labelKey.'.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.'.static::$groupKey);
    }

    public static function canCreate(): bool
    {
        return static::$writable && StaffAbilities::canWrite();
    }

    public static function canEdit($record): bool
    {
        return static::canCreate();
    }

    public static function canDelete($record): bool
    {
        return static::canCreate();
    }

    /**
     * Rows load through domain gRPC, never Eloquent.
     *
     * @return Builder<DomainRecord>
     */
    public static function getEloquentQuery(): Builder
    {
        throw new \RuntimeException('Domain resources load through gRPC');
    }

    /**
     * Create or update one row on the domain.
     *
     * @param  array<string, mixed>  $data
     */
    public static function store(Action $action, array $data, string $id = ''): DomainRecord
    {
        return DomainRecord::fromRow(static::guard($action, fn (): array => app(StaffWriteGateway::class)->save(static::$domain, $data, $id)), static::$domain);
    }

    /**
     * Run one domain call. A failure becomes a Hebrew toast and halts the action.
     *
     * @template T
     *
     * @param  Closure(): T  $call
     * @return T
     */
    public static function guard(Action $action, Closure $call): mixed
    {
        try {
            return $call();
        } catch (PlatformException $e) {
            Notification::make()->danger()->title(StaffErrors::message($e))->send();
            $action->halt();
        }
    }

    /**
     * Edit and delete row actions, shown to staff who may write.
     *
     * @return list<Action>
     */
    public static function rowActions(): array
    {
        return [
            EditAction::make()
                ->visible(fn (): bool => static::canCreate())
                ->using(fn (DomainRecord $record, array $data, Action $action): DomainRecord => static::store($action, $data, (string) $record->getKey())),
            DeleteAction::make()
                ->visible(fn (): bool => static::canCreate())
                ->using(fn (DomainRecord $record, Action $action): bool => static::guard($action, fn (): bool => app(StaffWriteGateway::class)->delete(static::$domain, (string) $record->getKey())['deleted'])),
        ];
    }

    /**
     * Hebrew label for a status-like value, or the raw value when there is none.
     */
    public static function stateLabel(?string $state): string
    {
        return $state !== null && Lang::has("admin.states.{$state}") ? __("admin.states.{$state}") : (string) $state;
    }
}
