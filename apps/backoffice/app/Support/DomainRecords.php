<?php

namespace App\Support;

use App\Grpc\DomainGateway;
use App\Models\DomainRecord;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Filament `records()` helper: one page of a domain resource as a paginator of DomainRecord.
 */
final class DomainRecords
{
    /**
     * Use as `$table->records(DomainRecords::source('cities'))`.
     */
    public static function source(string $resource): Closure
    {
        return fn (int|string $page, int|string $recordsPerPage, ?string $search, ?string $sortColumn, ?string $sortDirection, ?array $filters): LengthAwarePaginator => self::paginate(
            app(DomainGateway::class),
            $resource,
            (int) $page,
            (int) $recordsPerPage,
            $search,
            $sortColumn,
            $sortDirection,
            $filters ?? [],
        );
    }

    /**
     * @param  array<string, mixed>  $filters  Filament shape: name => ['value' => ...].
     */
    public static function paginate(
        DomainGateway $gateway,
        string $resource,
        int $page,
        int $recordsPerPage,
        ?string $search = null,
        ?string $sortColumn = null,
        ?string $sortDirection = null,
        array $filters = [],
    ): LengthAwarePaginator {
        $result = $gateway->staffResource('List', [
            'resource' => $resource,
            'page' => $page,
            'records_per_page' => $recordsPerPage,
            'search' => (string) $search,
            'sort_column' => (string) $sortColumn,
            'sort_direction' => (string) $sortDirection,
            'filters' => (object) array_filter(
                array_map(fn (mixed $state): mixed => is_array($state) ? ($state['value'] ?? null) : $state, $filters),
                fn (mixed $value): bool => filled($value),
            ),
        ]);

        return new LengthAwarePaginator(
            array_map(fn (array $row): DomainRecord => DomainRecord::fromRow($row, $resource), $result['data'] ?? []),
            (int) ($result['total'] ?? 0),
            (int) ($result['per_page'] ?? $recordsPerPage),
            (int) ($result['current_page'] ?? $page),
        );
    }
}
