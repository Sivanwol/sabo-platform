<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * In-memory row for any StaffResourceService resource. Persistence lives on the domain.
 */
final class DomainRecord extends Model
{
    protected $guarded = [];

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row, string $resource = 'domain_records'): self
    {
        $record = new self;
        $record->setTable($resource);
        $record->exists = filled($row['id'] ?? null);
        $record->setRawAttributes(['id' => (string) ($row['id'] ?? '')] + $row);

        return $record;
    }
}
