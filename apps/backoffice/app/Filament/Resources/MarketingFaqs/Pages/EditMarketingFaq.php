<?php

namespace App\Filament\Resources\MarketingFaqs\Pages;

use App\Filament\Resources\MarketingFaqs\MarketingFaqsResource;
use App\Grpc\MarketingWriteGateway;
use App\Models\MarketingFaqRecord;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMarketingFaq extends EditRecord
{
    protected static string $resource = MarketingFaqsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->action(function (): void {
                    app(MarketingWriteGateway::class)->deleteFaq([
                        'id' => (string) $this->getRecord()->getKey(),
                    ]);

                    $this->redirect(MarketingFaqsResource::getUrl('index'));
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var MarketingFaqRecord $record */
        $result = app(MarketingWriteGateway::class)->upsertFaq([
            'id' => (string) $record->getKey(),
            'placement' => (string) ($data['placement'] ?? $record->placement),
            'question' => (string) ($data['question'] ?? ''),
            'answer' => (string) ($data['answer'] ?? ''),
            'is_published' => (bool) ($data['is_published'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'image_file_id' => filled($data['image_file_id'] ?? null)
                ? (string) $data['image_file_id']
                : (string) ($record->image_file_id ?? ''),
        ]);

        return MarketingFaqRecord::fromRow($result);
    }
}
