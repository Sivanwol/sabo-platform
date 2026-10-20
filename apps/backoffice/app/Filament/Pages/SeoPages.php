<?php

namespace App\Filament\Pages;

use App\Grpc\DomainGateway;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * SEO page keys. Rows come from the domain over gRPC, not Eloquent.
 */
class SeoPages extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationLabel = 'SEO';

    protected static string|\BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.pages.seo-pages';

    /**
     * Table of CMS page keys.
     */
    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => app(DomainGateway::class)->seoPages())
            ->columns([
                TextColumn::make('key'),
                TextColumn::make('title'),
            ]);
    }
}
