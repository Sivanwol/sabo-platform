<?php

namespace App\Grpc;

use App\Staff\Resources\StaffResource;
use App\Staff\Resources\StaffResourceRegistry;
use App\Support\CurrentStaffActor;
use App\Support\StaffAuthorizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\ValidationFailed;

/**
 * Generic staff CRUD. Reads need any staff role; writes need admin and above.
 */
final class StaffResourceHandler
{
    private const MAX_PER_PAGE = 100;

    public function __construct(
        private readonly StaffResourceRegistry $registry = new StaffResourceRegistry,
        private readonly StaffAuthorizer $staff = new StaffAuthorizer,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{data: list<array<string, mixed>>, total: int, per_page: int, current_page: int, last_page: int}
     */
    public function list(array $payload): array
    {
        $this->staff->requireStaff(CurrentStaffActor::require());
        $resource = $this->registry->get((string) ($payload['resource'] ?? ''));
        $query = $resource->query();

        $search = trim((string) ($payload['search'] ?? ''));
        if ($search !== '' && $resource->searchable() !== []) {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($resource, $like): void {
                foreach ($resource->searchable() as $column) {
                    // "relation.column" searches the related row.
                    if (str_contains($column, '.')) {
                        [$relation, $field] = explode('.', $column, 2);
                        $q->orWhereHas($relation, fn ($related) => $related->where($field, 'like', $like));
                    } else {
                        $q->orWhere($column, 'like', $like);
                    }
                }
            });
        }

        foreach ((array) ($payload['filters'] ?? []) as $column => $value) {
            if (in_array($column, $resource->filterable(), true) && is_scalar($value) && $value !== '') {
                $resource->applyFilter($query, $column, $value);
            }
        }

        $sort = (string) ($payload['sort_column'] ?? '');
        $direction = strtolower((string) ($payload['sort_direction'] ?? '')) === 'desc' ? 'desc' : 'asc';
        if (in_array($sort, $resource->sortable(), true)) {
            $query->orderBy($sort, $direction);
        }
        $query->orderBy('id');

        $perPage = min(max((int) ($payload['records_per_page'] ?? 25), 1), self::MAX_PER_PAGE);
        $page = $query->paginate($perPage, ['*'], 'page', max((int) ($payload['page'] ?? 1), 1));

        return [
            'data' => $page->getCollection()->map(fn (Model $row): array => $resource->present($row))->values()->all(),
            'total' => $page->total(),
            'per_page' => $page->perPage(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{data: array<string, mixed>}
     */
    public function get(array $payload): array
    {
        $this->staff->requireStaff(CurrentStaffActor::require());
        $resource = $this->registry->get((string) ($payload['resource'] ?? ''));

        return ['data' => $resource->present($this->find($resource, (string) ($payload['id'] ?? '')))];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{data: array<string, mixed>}
     */
    public function save(array $payload): array
    {
        $resource = $this->registry->get((string) ($payload['resource'] ?? ''));
        $id = (string) ($payload['id'] ?? '');
        $row = $id === '' ? null : $this->find($resource, $id);
        $actor = $resource->authorizeMutation($this->staff, CurrentStaffActor::require(), $row);

        $data = $resource->prepare(array_intersect_key((array) ($payload['data'] ?? []), array_flip($resource->writable())), $row);
        $rules = $resource->rules($row);
        $validator = Validator::make($data, $row === null ? $rules : array_map(fn (mixed $rule): array => ['sometimes', ...Arr::wrap($rule)], $rules));
        if ($validator->fails()) {
            throw new ValidationFailed('הנתונים אינם תקינים ('.implode(', ', $validator->errors()->keys()).')', array_map(
                fn (string $field): array => ['code' => 'invalid', 'message' => $validator->errors()->first($field), 'field' => $field],
                $validator->errors()->keys(),
            ));
        }

        $row ??= $resource->newRow();
        $row->fill($data)->save();
        $this->staff->log($actor, 'staff.resource.saved', $row, ['resource' => $payload['resource'], 'id' => (string) $row->getKey()]);

        return ['data' => $resource->present($row)];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{deleted: bool}
     */
    public function delete(array $payload): array
    {
        $resource = $this->registry->get((string) ($payload['resource'] ?? ''));
        $row = $this->find($resource, (string) ($payload['id'] ?? ''));
        $actor = $resource->authorizeMutation($this->staff, CurrentStaffActor::require(), $row);

        $this->staff->log($actor, 'staff.resource.deleted', $row, ['resource' => $payload['resource'], 'id' => (string) $row->getKey()]);

        return ['deleted' => (bool) $row->delete()];
    }

    private function find(StaffResource $resource, string $id): Model
    {
        return ($id === '' ? null : $resource->query()->find($id)) ?? throw new NotFound;
    }
}
