<?php

namespace App\Filament\Resources\ContentPages\Schemas;

use App\Grpc\FileUploadGateway;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ContentPageForm
{
    /**
     * Edit form: SEO (live previews) and general settings, shown in the aside next to the Puck editor.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('content_page')->tabs([
                Tab::make(__('admin.resources.content_page.tab_seo'))->schema([
                    View::make('filament.resources.content-pages.seo-preview')->viewData(fn (Get $get): array => [
                        'host' => (string) parse_url((string) config('services.platform.url'), PHP_URL_HOST),
                        'slug' => (string) $get('slug'),
                        'title' => (string) ($get('draft_seo.title') ?: $get('title')),
                        'description' => (string) $get('draft_seo.description'),
                        'ogTitle' => (string) ($get('draft_seo.og_title') ?: $get('draft_seo.title') ?: $get('title')),
                        'ogDescription' => (string) ($get('draft_seo.og_description') ?: $get('draft_seo.description')),
                        'ogImage' => (string) ($get('draft_seo.og_image') ?: $get('draft_seo.og_image_path')),
                    ]),
                    TextInput::make('draft_seo.title')->label('כותרת העמוד')->maxLength(120)->live(debounce: 300)->helperText(self::counter(60)),
                    Textarea::make('draft_seo.description')->label('תיאור העמוד')->rows(3)->maxLength(300)->live(debounce: 300)->helperText(self::counter(160)),
                    TextInput::make('draft_seo.keywords')->label('מילות מפתח')->maxLength(300),
                    TextInput::make('draft_seo.og_title')->label('כותרת לשיתוף')->maxLength(120)->live(debounce: 300),
                    Textarea::make('draft_seo.og_description')->label('תיאור לשיתוף')->rows(2)->maxLength(300)->live(debounce: 300),
                    TextInput::make('draft_seo.og_image')->label('כתובת או נתיב תמונה לשיתוף')->maxLength(500)->live(onBlur: true),
                    FileUpload::make('og_upload')
                        ->label('העלאת תמונה לשיתוף')
                        ->image()
                        ->storeFiles(false)
                        ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => (string) (app(FileUploadGateway::class)
                            ->upload($file, 'seo', 'public', [], ['guest'])['path'] ?? '')),
                    TextInput::make('draft_seo.og_image_alt')->label('טקסט חלופי לתמונת שיתוף')->maxLength(200),
                    Select::make('draft_seo.og_type')
                        ->label('סוג Open Graph')
                        ->options(['website' => 'אתר', 'article' => 'מאמר']),
                    TextInput::make('draft_seo.canonical')->label('כתובת קנונית')->url()->maxLength(255),
                    Select::make('draft_seo.twitter_card')
                        ->label('סוג כרטיס טוויטר')
                        ->options(['summary' => 'רגיל', 'summary_large_image' => 'תמונה גדולה']),
                    Select::make('draft_seo.robots')
                        ->label('הנחיות לרובוטים')
                        ->options([
                            'index,follow' => 'הצגה ומעקב',
                            'noindex,follow' => 'ללא הצגה, עם מעקב',
                            'index,nofollow' => 'הצגה, ללא מעקב',
                            'noindex,nofollow' => 'ללא הצגה וללא מעקב',
                        ]),
                    Select::make('draft_seo.schema_type')
                        ->label('סוג Schema.org')
                        ->options([
                            'none' => 'ללא',
                            'WebPage' => 'עמוד אינטרנט',
                            'AboutPage' => 'עמוד אודות',
                            'ContactPage' => 'עמוד יצירת קשר',
                            'FAQPage' => 'שאלות ותשובות',
                        ])
                        ->live(),
                    Repeater::make('draft_seo.faq')
                        ->label('שאלות ותשובות')
                        ->visible(fn (Get $get): bool => $get('draft_seo.schema_type') === 'FAQPage')
                        ->schema([
                            TextInput::make('question')->label('שאלה')->required()->maxLength(500),
                            Textarea::make('answer')->label('תשובה')->required()->rows(2)->maxLength(2000),
                        ])
                        ->default([])
                        ->columnSpanFull(),
                ]),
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
            ])->columnSpanFull(),
        ]);
    }

    /**
     * "n / limit" under a live SEO field; the limit is a search-result recommendation, not enforced.
     */
    private static function counter(int $limit): Closure
    {
        return fn (?string $state): string => mb_strlen((string) $state).' / '.$limit;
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
