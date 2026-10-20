<?php

namespace App\Filament\Resources\MarketingRecommendations\Pages;

use App\Filament\Resources\MarketingRecommendations\MarketingRecommendationsResource;
use App\Grpc\MarketingWriteGateway;
use App\Models\MarketingRecommendationRecord;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMarketingRecommendation extends EditRecord
{
    protected static string $resource = MarketingRecommendationsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->action(function (): void {
                    app(MarketingWriteGateway::class)->deleteRecommendation([
                        'id' => (string) $this->getRecord()->getKey(),
                    ]);

                    $this->redirect(MarketingRecommendationsResource::getUrl('index'));
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var MarketingRecommendationRecord $record */
        $result = app(MarketingWriteGateway::class)->upsertRecommendation([
            'id' => (string) $record->getKey(),
            'advertiser_profile_id' => (string) ($data['advertiser_profile_id'] ?? ''),
            'body' => (string) ($data['body'] ?? ''),
            'is_published' => (bool) ($data['is_published'] ?? false),
        ]);

        return MarketingRecommendationRecord::fromRow($result);
    }
}
