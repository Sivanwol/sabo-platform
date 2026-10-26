<?php

namespace App\Filament\Resources\DynamicFormSubmissions;

use App\Filament\DomainResource;
use App\Filament\Resources\DynamicFormSubmissions\Pages\ManageDynamicFormSubmissions;
use App\Support\DomainRecords;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DynamicFormSubmissionsResource extends DomainResource
{
    protected static string $domain = 'dynamic_form_submissions';

    protected static string $labelKey = 'dynamic_form_submission';

    protected static string $groupKey = 'forms';

    protected static bool $writable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        $json = fn (mixed $state): string => is_array($state) ? (string) json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : (string) $state;

        return $schema->components([
            TextInput::make('form_name')->label(__('admin.fields.dynamic_form')),
            TextInput::make('status')->label(__('admin.fields.status')),
            Textarea::make('answers')->label(__('admin.fields.answers'))->formatStateUsing($json)->rows(8)->columnSpanFull(),
            Textarea::make('meta')->label(__('admin.fields.meta'))->formatStateUsing($json)->rows(4)->columnSpanFull(),
        ])->disabled();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->records(DomainRecords::source(static::$domain))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('form_name')->label(__('admin.fields.dynamic_form')),
                TextColumn::make('applicant_lead_id')->label(__('admin.fields.applicant_lead')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable()->formatStateUsing(fn (?string $state): string => static::stateLabel($state)),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDynamicFormSubmissions::route('/')];
    }
}
