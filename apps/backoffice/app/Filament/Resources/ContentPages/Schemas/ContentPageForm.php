<?php

namespace App\Filament\Resources\ContentPages\Schemas;

use App\Grpc\FileUploadGateway;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ContentPageForm
{
    /**
     * Edit form: general settings and SEO. The page body is edited in the Puck editor below it.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('content_page')->tabs([
                Tab::make(__('admin.resources.content_page.tab_general'))->schema([
                    ...self::titleAndSlug(),
                    Toggle::make('show_in_footer')
                        ->label(__('admin.fields.show_in_footer'))
                        ->default(false),
                    TextInput::make('footer_label')
                        ->label(__('admin.fields.footer_label'))
                        ->maxLength(120),
                    TextInput::make('footer_order')
                        ->label(__('admin.fields.footer_order'))
                        ->numeric()
                        ->default(0),
                ]),
                Tab::make('קידום אתר')->schema([
                    Section::make()->columns(2)->schema([
                        TextInput::make('draft_seo.title')->label('כותרת העמוד')->maxLength(120),
                        TextInput::make('draft_seo.keywords')->label('מילות מפתח')->maxLength(300),
                        Textarea::make('draft_seo.description')->label('תיאור העמוד')->rows(3)->maxLength(300)->columnSpanFull(),
                        TextInput::make('draft_seo.og_title')->label('כותרת לשיתוף')->maxLength(120),
                        TextInput::make('draft_seo.canonical_url')->label('כתובת קנונית')->url()->maxLength(255),
                        Textarea::make('draft_seo.og_description')->label('תיאור לשיתוף')->rows(2)->maxLength(300)->columnSpanFull(),
                        TextInput::make('draft_seo.og_image_path')->label('נתיב תמונה לשיתוף')->maxLength(255),
                        FileUpload::make('og_upload')
                            ->label('העלאת תמונה לשיתוף')
                            ->image()
                            ->storeFiles(false)
                            ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => (string) (app(FileUploadGateway::class)
                                ->upload($file, 'seo', 'public', [], ['guest'])['path'] ?? '')),
                        Select::make('draft_seo.twitter_card')
                            ->label('סוג כרטיס טוויטר')
                            ->options(['summary' => 'רגיל', 'summary_large_image' => 'תמונה גדולה']),
                        Toggle::make('draft_seo.noindex')->label('מניעת אינדוקס'),
                    ]),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    /**
     * Create form: just enough to start a draft.
     */
    public static function configureCreate(Schema $schema): Schema
    {
        return $schema->components(self::titleAndSlug());
    }

    /**
     * @return list<mixed>
     */
    private static function titleAndSlug(): array
    {
        return [
            TextInput::make('title')
                ->label(__('admin.fields.title'))
                ->required()
                ->maxLength(160),
            TextInput::make('slug')
                ->label(__('admin.fields.slug'))
                ->helperText('אפשר להשאיר ריק — המזהה ייווצר מהכותרת.')
                ->maxLength(160),
        ];
    }
}
