<?php

namespace App\Filament\Resources\MarketingFaqs\Pages;

use App\Filament\Resources\MarketingFaqs\MarketingFaqsResource;
use App\Grpc\MarketingWriteGateway;
use App\Models\MarketingFaqRecord;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMarketingFaq extends CreateRecord
{
    protected static string $resource = MarketingFaqsResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $result = app(MarketingWriteGateway::class)->upsertFaq([
            'placement' => (string) ($data['placement'] ?? ''),
            'question' => (string) ($data['question'] ?? ''),
            'answer' => (string) ($data['answer'] ?? ''),
            'is_published' => (bool) ($data['is_published'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'image_file_id' => filled($data['image_file_id'] ?? null) ? (string) $data['image_file_id'] : '',
        ]);

        return MarketingFaqRecord::fromRow($result);
    }
}
