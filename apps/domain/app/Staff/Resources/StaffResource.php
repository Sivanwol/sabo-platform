<?php

namespace App\Staff\Resources;

use App\Models\User;
use App\Support\StaffAuthorizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Staff\StaffActor;

/**
 * One staff-editable table. Subclasses only name the model and its columns.
 */
abstract class StaffResource
{
    /** @var class-string<Model> */
    protected string $model;

    /** @var list<string> Columns matched by the free-text search. */
    protected array $searchable = [];

    /** @var list<string> Columns a caller may sort by. */
    protected array $sortable = ['id'];

    /** @var list<string> Columns a caller may filter on (equality). */
    protected array $filterable = [];

    /** @var list<string> Columns returned to the back office. */
    protected array $visible = ['id'];

    /** @var list<string> Columns Save may write. */
    protected array $writable = [];

    /** @var bool Staff may list and read, never Save or Delete. */
    protected bool $readOnly = false;

    /**
     * @return Builder<Model>
     */
    public function query(): Builder
    {
        return $this->model::query();
    }

    /**
     * @return list<string>
     */
    public function searchable(): array
    {
        return $this->searchable;
    }

    /**
     * @return list<string>
     */
    public function sortable(): array
    {
        return $this->sortable;
    }

    /**
     * @return list<string>
     */
    public function filterable(): array
    {
        return $this->filterable;
    }

    /**
     * @return list<string>
     */
    public function writable(): array
    {
        return $this->writable;
    }

    /**
     * One equality filter. Override for filters that are not a plain column.
     *
     * @param  Builder<Model>  $query
     */
    public function applyFilter(Builder $query, string $column, mixed $value): void
    {
        $query->where($column, $value);
    }

    /**
     * @return array<string, mixed>
     */
    public function present(Model $row): array
    {
        $out = array_intersect_key($row->toArray(), array_flip($this->visible));
        $out['id'] = (string) $row->getKey();

        return $out;
    }

    public function newRow(): Model
    {
        return new $this->model;
    }

    /**
     * Who may write this row. Default: admin and above. $row is null on create.
     */
    public function authorizeMutation(StaffAuthorizer $staff, StaffActor $actor, ?Model $row): User
    {
        $user = $staff->requireCanMutateAds($actor);

        return $this->readOnly ? throw new Forbidden : $user;
    }

    /**
     * Validation rules for the writable fields. $row is null on create. Updates only check keys that were sent.
     *
     * @return array<string, mixed>
     */
    public function rules(?Model $row): array
    {
        return [];
    }

    /**
     * Last chance to adjust the filtered input before it is validated and saved.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepare(array $data, ?Model $row): array
    {
        return $data;
    }
}
