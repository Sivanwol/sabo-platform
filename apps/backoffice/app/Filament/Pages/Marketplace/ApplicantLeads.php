<?php

namespace App\Filament\Pages\Marketplace;

use App\Filament\DomainTablePage;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class ApplicantLeads extends DomainTablePage
{
    protected static ?int $navigationSort = 80;

    protected static function resource(): string
    {
        return 'applicant_leads';
    }

    protected static function labelKey(): string
    {
        return 'applicant_lead';
    }

    protected static function group(): string
    {
        return 'marketplace';
    }

    protected static function columns(): array
    {
        return [
            TextColumn::make('first_name')->label(__('admin.fields.first_name'))->sortable(),
            TextColumn::make('last_name')->label(__('admin.fields.last_name'))->sortable(),
            TextColumn::make('phone')->label(__('admin.fields.phone')),
            IconColumn::make('phone_verified')->label(__('admin.fields.phone_verified'))->boolean(),
            TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable(),
            TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime('d/m/Y H:i')->sortable(),
        ];
    }

    protected static function filters(): array
    {
        return [SelectFilter::make('status')->label(__('admin.fields.status'))->options([
            'pending' => __('admin.states.pending'),
            'accepted' => 'התקבל',
            'rejected' => __('admin.states.rejected'),
        ])];
    }
}
