<?php

namespace App\Filament\Resources\MarketingRecommendations\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MarketingRecommendationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('לקוח')
                    ->schema([
                        TextInput::make('advertiser_profile_id')
                            ->label('מזהה פרופיל מפרסם')
                            ->required()
                            ->numeric(),
                    ]),
                Section::make('המלצה')
                    ->schema([
                        Textarea::make('body')
                            ->label('תוכן ההמלצה')
                            ->required()
                            ->rows(4)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                        Toggle::make('is_published')
                            ->label('מפורסם')
                            ->default(false),
                    ]),
            ]);
    }
}
