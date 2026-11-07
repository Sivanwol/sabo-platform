<?php

namespace App\Filament\Pages;

use App\Grpc\DomainGateway;
use App\Grpc\FileUploadGateway;
use App\Grpc\MarketingWriteGateway;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Sabo\Contracts\Exceptions\ConflictStale;
use Sabo\Contracts\Exceptions\ProviderFailed;

/**
 * SEO for every registry page key. Rows come from the domain over gRPC, not Eloquent.
 */
class SeoPages extends Page implements HasTable
{
    use InteractsWithTable;

    /**
     * Hebrew name per wire key.
     */
    public const LABELS = [
        'home' => 'דף הבית',
        'landing.esek' => 'דף נחיתה — עסקים',
        'landing.shaliach' => 'דף נחיתה — שליחים',
        'register.esek' => 'הרשמה — עסקים',
        'register.shaliach' => 'הרשמה — שליחים',
        'login' => 'התחברות',
        'terms' => 'תנאי שימוש',
        'privacy' => 'מדיניות פרטיות',
        'cookies' => 'מדיניות עוגיות',
        'accessibility' => 'הצהרת נגישות',
    ];

    protected static ?string $navigationLabel = 'קידום אתר';

    protected static string|\BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.pages.seo-pages';

    public function getTitle(): string
    {
        return 'קידום אתר';
    }

    /**
     * Table of CMS page keys with an edit action per row.
     */
    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => collect(app(DomainGateway::class)->seoPages())->keyBy('key')->all())
            ->columns([
                TextColumn::make('label')
                    ->label('עמוד')
                    ->state(fn (array $record): string => self::LABELS[$record['key']] ?? $record['key']),
                TextColumn::make('key')->label('מפתח'),
                TextColumn::make('title')->label('כותרת'),
                TextColumn::make('version')->label('גרסה'),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('עריכה')
                    ->modalHeading('עריכת קידום אתר')
                    ->schema(self::formFields())
                    ->fillForm(fn (array $record): array => $record)
                    ->action(function (array $data, array $record): void {
                        $this->save($record, $data);
                    }),
            ]);
    }

    /**
     * @return list<mixed>
     */
    public static function formFields(): array
    {
        return [
            TextInput::make('title')->label('כותרת')->required()->maxLength(160),
            Textarea::make('description')->label('תיאור')->rows(3)->maxLength(320),
            TextInput::make('keywords')->label('מילות מפתח')->maxLength(500),
            TextInput::make('canonical')->label('כתובת קנונית')->url()->maxLength(500),
            Select::make('robots')
                ->label('הנחיות לרובוטים')
                ->options([
                    'index,follow' => 'הצגה ומעקב',
                    'noindex,follow' => 'ללא הצגה, עם מעקב',
                    'index,nofollow' => 'הצגה, ללא מעקב',
                    'noindex,nofollow' => 'ללא הצגה וללא מעקב',
                ]),
            TextInput::make('og_title')->label('כותרת לשיתוף')->maxLength(160),
            Textarea::make('og_description')->label('תיאור לשיתוף')->rows(3)->maxLength(320),
            TextInput::make('og_image')->label('כתובת תמונה לשיתוף')->url()->maxLength(500),
            FileUpload::make('og_upload')
                ->label('העלאת תמונה לשיתוף')
                ->image()
                ->storeFiles(false)
                ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => (string) (app(FileUploadGateway::class)
                    ->upload($file, 'seo', 'public', [], ['guest'])['url'] ?? '')),
            Select::make('twitter_card')
                ->label('סוג כרטיס טוויטר')
                ->options([
                    'summary' => 'רגיל',
                    'summary_large_image' => 'תמונה גדולה',
                ]),
            TextInput::make('og_image_alt')->label('טקסט חלופי לתמונת שיתוף')->maxLength(200),
            Select::make('og_type')
                ->label('סוג Open Graph')
                ->options([
                    'website' => 'אתר',
                    'article' => 'מאמר',
                ]),
            Select::make('schema_type')
                ->label('סוג Schema.org')
                ->options([
                    'none' => 'ללא',
                    'WebPage' => 'עמוד אינטרנט',
                    'AboutPage' => 'עמוד אודות',
                    'ContactPage' => 'עמוד יצירת קשר',
                    'FAQPage' => 'שאלות ותשובות',
                ])
                ->live(),
            Repeater::make('faq')
                ->label('שאלות ותשובות')
                ->visible(fn (Get $get): bool => $get('schema_type') === 'FAQPage')
                ->schema([
                    TextInput::make('question')->label('שאלה')->required()->maxLength(500),
                    Textarea::make('answer')->label('תשובה')->required()->rows(2)->maxLength(2000),
                ])
                ->default([])
                ->columnSpanFull(),
        ];
    }

    /**
     * Upsert with the row version, then purge caches. A stale version shows a Hebrew warning.
     *
     * @param  array<string, mixed>  $record
     * @param  array<string, mixed>  $data
     */
    public function save(array $record, array $data): void
    {
        $upload = $data['og_upload'] ?? null;
        unset($data['og_upload']);
        $upload = is_array($upload) ? (reset($upload) ?: null) : $upload;
        if (filled($upload)) {
            $data['og_image'] = (string) $upload;
        }

        try {
            app(MarketingWriteGateway::class)->upsertSeoPage([
                ...$data,
                'key' => $record['key'],
                'version' => (int) $record['version'],
            ]);
        } catch (ConflictStale|ProviderFailed $e) {
            // The domain worker flattens errors to "Class: message" strings, so a stale version arrives as ProviderFailed.
            if ($e instanceof ProviderFailed && ! str_contains($e->getMessage(), 'ConflictStale')) {
                throw $e;
            }

            Notification::make()
                ->danger()
                ->title('העמוד עודכן על ידי משתמש אחר')
                ->body('טענו מחדש את הרשימה ונסו שוב.')
                ->send();

            return;
        }

        Notification::make()->success()->title('נשמר')->send();
    }
}
