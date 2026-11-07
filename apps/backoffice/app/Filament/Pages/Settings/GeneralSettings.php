<?php

namespace App\Filament\Pages\Settings;

use App\Filament\SystemSettingsPage;
use App\Grpc\FileUploadGateway;
use App\Grpc\SystemWriteGateway;
use App\Support\StaffErrors;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Sabo\Contracts\PlatformException;

/**
 * Site contact for every marketing footer, plus share-image and Twitter defaults for document head.
 */
class GeneralSettings extends SystemSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 80;

    protected static string $group = 'general';

    protected static string $translationKey = 'general_settings';

    protected function components(): array
    {
        return [
            Section::make(__('admin.pages.general_settings.contact_title'))
                ->columns(2)
                ->schema([
                    TextInput::make('contact_email')
                        ->label(__('admin.fields.contact_email'))
                        ->email()
                        ->maxLength(255),
                    TextInput::make('contact_phone')
                        ->label(__('admin.fields.contact_phone'))
                        ->tel()
                        ->maxLength(40),
                    TextInput::make('contact_whatsapp')
                        ->label(__('admin.fields.contact_whatsapp'))
                        ->tel()
                        ->maxLength(40),
                ]),
            Section::make(__('admin.pages.general_settings.head_title'))
                ->columns(2)
                ->schema([
                    TextInput::make('twitter_handle')
                        ->label(__('admin.fields.twitter_handle'))
                        ->placeholder('@sabo')
                        ->maxLength(50),
                    TextInput::make('default_og_image')
                        ->label(__('admin.fields.default_og_image'))
                        ->url()
                        ->maxLength(500),
                    FileUpload::make('default_og_upload')
                        ->label(__('admin.fields.default_og_upload'))
                        ->image()
                        ->storeFiles(false)
                        ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => (string) (app(FileUploadGateway::class)
                            ->upload($file, 'seo', 'public', [], ['guest'])['url'] ?? '')),
                ]),
        ];
    }

    public function save(): void
    {
        abort_unless($this->canSave(), 403);

        $state = $this->form->getState();
        $upload = $state['default_og_upload'] ?? null;
        $upload = is_array($upload) ? (reset($upload) ?: null) : $upload;
        if (filled($upload)) {
            $state['default_og_image'] = (string) $upload;
        }
        unset($state['default_og_upload']);

        try {
            $this->form->fill(app(SystemWriteGateway::class)->saveSettings(static::$group, $state));
        } catch (PlatformException $e) {
            Notification::make()->danger()->title(StaffErrors::message($e))->send();

            return;
        }

        Notification::make()->success()->title(__('admin.messages.settings_saved'))->send();
    }
}
