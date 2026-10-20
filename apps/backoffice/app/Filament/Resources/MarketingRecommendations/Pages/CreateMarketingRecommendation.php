<?php

namespace App\Filament\Resources\MarketingRecommendations\Pages;

use App\Filament\Resources\MarketingRecommendations\MarketingRecommendationsResource;
use App\Grpc\MarketingWriteGateway;
use App\Models\MarketingRecommendationRecord;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMarketingRecommendation extends CreateRecord
{
    protected static string $resource = MarketingRecommendationsResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $result = app(MarketingWriteGateway::class)->upsertRecommendation([
            'advertiser_profile_id' => (string) ($data['advertiser_profile_id'] ?? ''),
            'body' => (string) ($data['body'] ?? ''),
            'is_published' => (bool) ($data['is_published'] ?? false),
        ]);

        return MarketingRecommendationRecord::fromRow($result);
    }
}
