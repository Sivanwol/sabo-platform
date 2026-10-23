<?php

namespace App\Models;

use App\Grpc\DomainGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * In-memory content page row for Filament. Persistence lives on the domain.
 *
 * Livewire restores a model held in a component property by querying the database.
 * There is none here, so restoration asks the domain for the page instead.
 *
 * @property string $id
 * @property string $title
 * @property string $slug
 * @property string $status
 * @property int $version
 * @property array<string, mixed> $draft_content
 * @property array<string, mixed> $draft_seo
 */
final class ContentPageRecord extends Model
{
    protected $guarded = [];

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        $record = new self;
        $record->exists = filled($row['id'] ?? null);
        $record->setRawAttributes(['id' => (string) ($row['id'] ?? '')] + $row);

        return $record;
    }

    /**
     * @param  mixed  $ids
     */
    public function newQueryForRestoration($ids): object
    {
        return new class($ids)
        {
            public function __construct(private readonly mixed $id) {}

            public function useWritePdo(): static
            {
                return $this;
            }

            public function firstOrFail(): ContentPageRecord
            {
                $row = app(DomainGateway::class)->findContentPage((string) $this->id);

                return $row === null
                    ? throw (new ModelNotFoundException)->setModel(ContentPageRecord::class, [$this->id])
                    : ContentPageRecord::fromRow($row);
            }
        };
    }
}
