<?php

namespace App\Filament\Resources\DynamicForms;

use App\Filament\DomainResource;
use App\Filament\Resources\DynamicForms\Pages\ManageDynamicForms;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DynamicFormsResource extends DomainResource
{
    protected static string $domain = 'dynamic_forms';

    protected static string $labelKey = 'dynamic_form';

    protected static string $groupKey = 'forms';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
            TextInput::make('slug')->label(__('admin.fields.url'))->required()->maxLength(255),
            TextInput::make('context')->label(__('admin.fields.context'))->default('external')->required()->maxLength(50),
            TextInput::make('status')->label(__('admin.fields.status'))->default('active')->required()->maxLength(25),
            Textarea::make('schema')->label(__('admin.fields.field_schema'))
                ->default('[]')
                ->required()
                ->rules(['json'])
                ->rows(10)
                ->formatStateUsing(fn (mixed $state): string => is_array($state) ? (string) json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : (string) $state)
                ->dehydrateStateUsing(fn (?string $state): array => (array) json_decode((string) $state, true))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->searchable()
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->sortable(),
                TextColumn::make('slug')->label(__('admin.fields.url'))->sortable(),
                TextColumn::make('context')->label(__('admin.fields.context')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable()->formatStateUsing(fn (?string $state): string => static::stateLabel($state)),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(['active' => static::stateLabel('active'), 'inactive' => static::stateLabel('inactive')]),
            ])
            ->recordActions(static::rowActions());
    }

    public static function getPages(): array
    {
        return ['index' => ManageDynamicForms::route('/')];
    }
}
