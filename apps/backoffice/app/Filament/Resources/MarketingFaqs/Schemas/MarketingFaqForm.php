<?php

namespace App\Filament\Resources\MarketingFaqs\Schemas;

use App\Enums\FaqPlacement;
use App\Grpc\FileUploadGateway;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class MarketingFaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('placement')
                    ->label('מיקום')
                    ->options(FaqPlacement::options())
                    ->default(FaqPlacement::Home->value)
                    ->required()
                    ->live(),
                TextInput::make('question')
                    ->label('שאלה')
                    ->required()
                    ->maxLength(500),
                Textarea::make('answer')
                    ->label('תשובה')
                    ->required()
                    ->rows(5)
                    ->maxLength(5000)
                    ->columnSpanFull(),
                FileUpload::make('image_file_id')
                    ->label('תמונה')
                    ->helperText('אופציונלי — מועלה ל-platform-api')
                    ->image()
                    ->storeFiles(false)
                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                        $record = app(FileUploadGateway::class)->upload(
                            $file,
                            'marketing/faqs',
                            'public',
                            [],
                            ['guest'],
                        );

                        return (string) ($record['id'] ?? '');
                    })
                    ->columnSpanFull(),
                Toggle::make('is_published')
                    ->label('מפורסם')
                    ->default(false),
                TextInput::make('sort_order')
                    ->label('סדר')
                    ->numeric()
                    ->default(0)
                    ->required(),
            ]);
    }
}
