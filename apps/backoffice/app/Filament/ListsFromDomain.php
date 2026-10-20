<?php

namespace App\Filament;

use App\Grpc\DomainGateway;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Staff tables read the domain gRPC gateway. They do not query Eloquent.
 */
trait ListsFromDomain
{
    /**
     * Build the index table from the gateway.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => app(DomainGateway::class)->listResource(static::class))
            ->columns([
                TextColumn::make('id'),
                TextColumn::make('name'),
            ]);
    }
}
