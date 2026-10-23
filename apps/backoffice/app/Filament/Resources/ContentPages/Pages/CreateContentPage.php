<?php

namespace App\Filament\Resources\ContentPages\Pages;

use App\Filament\Resources\ContentPages\ContentPagesResource;
use App\Filament\Resources\ContentPages\Schemas\ContentPageForm;
use App\Grpc\ContentWriteGateway;
use App\Models\ContentPageRecord;
use App\Support\ContentErrors;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Sabo\Contracts\PlatformException;

class CreateContentPage extends CreateRecord
{
    protected static string $resource = ContentPagesResource::class;

    public function form(Schema $schema): Schema
    {
        return ContentPageForm::configureCreate($schema);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            $row = app(ContentWriteGateway::class)->create((string) ($data['title'] ?? ''), (string) ($data['slug'] ?? ''));
        } catch (PlatformException $e) {
            Notification::make()->danger()->title(ContentErrors::message($e))->send();
            $this->halt();
        }

        return ContentPageRecord::fromRow($row);
    }

    protected function getRedirectUrl(): string
    {
        return ContentPagesResource::getUrl('edit', ['record' => $this->record]);
    }
}
