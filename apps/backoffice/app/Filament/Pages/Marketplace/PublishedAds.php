<?php

namespace App\Filament\Pages\Marketplace;

use App\Filament\DomainTablePage;
use App\Grpc\MarketplaceWriteGateway;
use App\Models\DomainRecord;
use App\Support\StaffAbilities;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;

class PublishedAds extends DomainTablePage
{
    protected static ?int $navigationSort = 10;

    protected static function resource(): string
    {
        return 'published_ads';
    }

    protected static function labelKey(): string
    {
        return 'published_ad';
    }

    protected static function group(): string
    {
        return 'marketplace';
    }

    protected static function columns(): array
    {
        return [
            TextColumn::make('public_number')->label(__('admin.fields.public_number'))->sortable()->copyable(),
            TextColumn::make('title')->label(__('admin.fields.title'))->limit(40)->sortable(),
            TextColumn::make('advertiser_name')->label(__('admin.resources.advertiser_profile.singular')),
            TextColumn::make('city_name')->label(__('admin.fields.city')),
            TextColumn::make('status')->label(__('admin.fields.status'))->badge()->sortable()
                ->formatStateUsing(fn (?string $state): string => __("admin.states.{$state}")),
            TextColumn::make('payment_status')->label(__('admin.fields.payment_status'))->badge()
                ->formatStateUsing(fn (?string $state): string => __("admin.states.{$state}")),
            TextColumn::make('weight')->label(__('admin.fields.weight'))->numeric()->sortable(),
            IconColumn::make('is_internal')->label(__('admin.fields.is_internal'))->boolean(),
            TextColumn::make('ends_at')->label(__('admin.fields.ends_at'))->dateTime('d/m/Y H:i')->sortable(),
        ];
    }

    protected static function filters(): array
    {
        return [
            SelectFilter::make('status')->label(__('admin.fields.status'))->options(
                collect(['draft', 'scheduled', 'active', 'fulfilled', 'suspended', 'removed'])
                    ->mapWithKeys(fn (string $status): array => [$status => __("admin.states.{$status}")])
                    ->all(),
            ),
            SelectFilter::make('payment_status')->label(__('admin.fields.payment_status'))->options(
                collect(['not_required', 'pending', 'paid', 'failed', 'refunded'])
                    ->mapWithKeys(fn (string $status): array => [$status => __("admin.states.{$status}")])
                    ->all(),
            ),
        ];
    }

    protected function rowActions(): array
    {
        if (! StaffAbilities::canWriteContent()) {
            return [];
        }

        $moderate = fn (string $name, string $label, string $done): Action => Action::make($name)
            ->label($label)
            ->requiresConfirmation()
            ->modalHeading(__('admin.messages.ad_operational_action_heading'))
            ->modalDescription(__('admin.messages.ad_operational_action_description'))
            ->schema([Textarea::make('reason')->label(__('admin.fields.reason'))])
            ->action(fn (array $data, DomainRecord $record) => $this->write(
                fn () => app(MarketplaceWriteGateway::class)->moderateAd((string) $record->getKey(), $name, (string) ($data['reason'] ?? '')),
                $done,
            ));

        return [
            Action::make('improve_text')
                ->label(__('admin.actions.improve_text'))
                ->action(fn (DomainRecord $record) => $this->write(fn () => app(MarketplaceWriteGateway::class)->improveAdText((string) $record->getKey()))),
            $moderate('suspend', __('admin.actions.suspend'), __('admin.messages.ad_suspended')),
            $moderate('remove', __('admin.actions.remove'), __('admin.messages.ad_removed')),
            $moderate('promote', __('admin.actions.promote'), __('admin.messages.ad_promoted')),
        ];
    }
}
