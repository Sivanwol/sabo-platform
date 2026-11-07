<?php

namespace App\Filament\Resources\ContentPages\Pages;

use App\Filament\Resources\ContentPages\ContentPagesResource;
use App\Grpc\ContentWriteGateway;
use App\Grpc\DomainGateway;
use App\Models\ContentPageRecord;
use App\Support\ContentErrors;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Sabo\Contracts\PlatformException;

/**
 * Puck editor plus page settings. The editor saves the draft body through saveEditor()
 * (manual or 5-minute autosave); the form saves title, slug, SEO and footer settings.
 */
class EditContentPage extends EditRecord
{
    protected static string $resource = ContentPagesResource::class;

    protected string $view = 'filament.resources.content-pages.edit-content-page';

    /**
     * Editor body mirrored by the browser without a request (`$wire.$set(..., false)`), so it rides along
     * with the next call. Publish, preview and live edit save it first. Null means nothing is pending.
     *
     * @var array<string, mixed>|null
     */
    public ?array $pendingContent = null;

    /**
     * @var list<array<string, mixed>>|null
     */
    private ?array $revisions = null;

    /**
     * Filament would re-read the record through route binding. The record already restores
     * itself from the domain, so skip the second read.
     */
    protected function resolveRecordPropertyFromLivewire(): void {}

    public function getTitle(): string|Htmlable
    {
        return __('admin.resources.content_page.editor').': '.$this->getRecord()->getAttribute('title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label(__('admin.resources.content_page.preview'))
                ->action(fn () => $this->js('window.open('.json_encode($this->previewUrl()).', "_blank")')),
            Action::make('viewPublic')
                ->label(__('admin.resources.content_page.view_public'))
                ->visible(fn (): bool => $this->getRecord()->getAttribute('status') === 'published')
                ->url(fn (): string => $this->publicUrl(), shouldOpenInNewTab: true),
            Action::make('liveEdit')
                ->label(__('admin.resources.content_page.live_edit'))
                ->visible(fn (): bool => ContentPagesResource::canEdit($this->getRecord()))
                ->action(fn () => $this->js('window.open('.json_encode($this->liveEditUrl()).', "_blank")')),
            Action::make('publish')
                ->label(__('admin.resources.content_page.publish'))
                ->color('success')
                ->requiresConfirmation()
                ->action(function (): void {
                    if ($this->flushPending()) {
                        $this->change(fn (ContentWriteGateway $gateway): array => $gateway->publish($this->pageId()), __('admin.resources.content_page.publish'));
                    }
                }),
            Action::make('unpublish')
                ->label(__('admin.resources.content_page.unpublish'))
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->getRecord()->getAttribute('status') === 'published')
                ->action(fn () => $this->change(fn (ContentWriteGateway $gateway): array => $gateway->unpublish($this->pageId()), __('admin.resources.content_page.unpublish'))),
            DeleteAction::make()
                ->action(function (): void {
                    try {
                        app(ContentWriteGateway::class)->delete($this->pageId());
                    } catch (PlatformException $e) {
                        Notification::make()->danger()->title(ContentErrors::message($e))->send();

                        return;
                    }

                    $this->redirect(ContentPagesResource::getUrl('index'));
                }),
        ];
    }

    /**
     * Read-only draft URL on the platform, valid for 30 minutes. Saves pending editor changes first.
     */
    public function previewUrl(): string
    {
        $this->flushPending();

        return ContentPagesResource::platformDraftUrl($this->pageId(), 'view');
    }

    /**
     * Live editor URL on the platform (edit token, admin and above, valid for 2 hours).
     */
    public function liveEditUrl(): string
    {
        $this->authorizeAccess();
        $this->flushPending();

        return ContentPagesResource::platformDraftUrl($this->pageId(), 'edit');
    }

    /** Published guest page: `/{slug}` on the public Next.js host. */
    public function publicUrl(): string
    {
        return ContentPagesResource::platformPublicUrl((string) $this->getRecord()->getAttribute('slug'));
    }

    /**
     * Save bridge for the editor: `manual` for the שמירה button and Ctrl/Cmd+S, `autosave` for the timer.
     * A version conflict reloads the latest draft into the editor.
     *
     * @param  array<string, mixed>  $content  Puck document.
     * @return array{ok: bool, version?: int, message: string, conflict?: bool}
     */
    public function saveEditor(array $content, string $kind = 'autosave'): array
    {
        $this->authorizeAccess();

        try {
            $row = app(ContentWriteGateway::class)->saveDraft($this->pageId(), $this->version(), [
                'content' => $content,
                'revision_kind' => $kind === 'manual' ? 'manual' : 'autosave',
            ]);
        } catch (PlatformException $e) {
            $conflict = str_contains($e->getMessage(), 'ConflictStale');
            if ($conflict) {
                $this->adopt(app(DomainGateway::class)->staffContent('Get', ['id' => $this->pageId()]), reloadEditor: true);
            }

            return ['ok' => false, 'conflict' => $conflict, 'message' => ContentErrors::message($e)];
        }

        $this->record = ContentPageRecord::fromRow($row);
        $this->pendingContent = null;
        $this->revisions = null;

        $time = now()->timezone(config('app.timezone'))->format('H:i');

        return [
            'ok' => true,
            'version' => (int) ($row['version'] ?? 0),
            'message' => __('admin.resources.content_page.saved_at', ['time' => $time]),
        ];
    }

    public function restoreRevision(string $revisionId): void
    {
        $this->authorizeAccess();

        $this->change(fn (ContentWriteGateway $gateway): array => $gateway->restoreRevision($this->pageId(), $revisionId), __('admin.resources.content_page.restore'), reloadEditor: true);
    }

    public function republishRevision(string $revisionId): void
    {
        $this->authorizeAccess();

        $this->change(fn (ContentWriteGateway $gateway): array => $gateway->republishRevision($this->pageId(), $revisionId), __('admin.resources.content_page.republish'), reloadEditor: true);
    }

    /**
     * Newest first. Only the latest autosave stays in the list; older ones are flagged `older` and collapse.
     *
     * @return list<array{id: string, number: int, kind: string, label: string, created_at: string, note: string, current: bool, older: bool}>
     */
    public function revisionRows(): array
    {
        $rows = $this->loadRevisions();
        usort($rows, fn (array $a, array $b): int => (int) ($b['number'] ?? 0) <=> (int) ($a['number'] ?? 0));
        $seenAutosave = false;
        $out = [];

        foreach (array_slice($rows, 0, 40) as $i => $row) {
            $kind = (string) ($row['kind'] ?? 'autosave');
            $older = $kind === 'autosave' && $seenAutosave;
            $seenAutosave = $seenAutosave || $kind === 'autosave';
            $out[] = [
                'id' => (string) $row['id'],
                'number' => (int) ($row['number'] ?? 0),
                'kind' => $kind,
                'label' => __('admin.states.content_page_revision_kind.'.$kind, ['number' => (int) ($row['restored_from_number'] ?? 0)]),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'note' => (string) ($row['note'] ?? ''),
                'current' => $i === 0,
                'older' => $older,
            ];
        }

        return $out;
    }

    /**
     * Form save: settings and SEO. The body stays as autosaved.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $seo = (array) ($data['draft_seo'] ?? []);
        $upload = $data['og_upload'] ?? null;
        $upload = is_array($upload) ? (reset($upload) ?: null) : $upload;
        if (filled($upload)) {
            $seo['og_image'] = (string) $upload;
            $seo['og_image_path'] = (string) $upload;
        }

        try {
            $row = app(ContentWriteGateway::class)->saveDraft((string) $record->getKey(), (int) $record->getAttribute('version'), [
                'title' => (string) ($data['title'] ?? ''),
                'slug' => (string) ($data['slug'] ?? ''),
                'seo' => $seo,
                'show_in_footer' => (bool) ($data['show_in_footer'] ?? false),
                'footer_label' => (string) ($data['footer_label'] ?? ''),
                'footer_order' => (int) ($data['footer_order'] ?? 0),
                'revision_kind' => 'manual',
            ]);
        } catch (PlatformException $e) {
            Notification::make()->danger()->title(ContentErrors::message($e))->send();
            $this->halt();
        }

        return $this->record = ContentPageRecord::fromRow($row);
    }

    /**
     * Editor bootstrap data for the React root.
     *
     * @return array{content: mixed, status: string}
     */
    public function editorPayload(): array
    {
        $record = $this->getRecord();

        return ['content' => $record->getAttribute('draft_content'), 'status' => __('admin.states.content_page_status.'.$record->getAttribute('status'))];
    }

    /**
     * Run one lifecycle write, refresh the record and form, and tell the editor to reload when the draft changed.
     *
     * @param  callable(ContentWriteGateway): array<string, mixed>  $write
     */
    private function change(callable $write, string $title, bool $reloadEditor = false): void
    {
        try {
            $row = $write(app(ContentWriteGateway::class));
        } catch (PlatformException $e) {
            Notification::make()->danger()->title(ContentErrors::message($e))->send();

            return;
        }

        $this->adopt($row, $reloadEditor);

        Notification::make()->success()->title($title)->send();
    }

    /**
     * Take a domain row as the current record; optionally push its draft into the editor and drop pending changes.
     *
     * @param  array<string, mixed>  $row
     */
    private function adopt(array $row, bool $reloadEditor): void
    {
        $this->record = ContentPageRecord::fromRow($row);
        $this->revisions = null;
        $this->fillForm();

        if ($reloadEditor) {
            $this->pendingContent = null;
            $this->dispatch('content-editor-reset', content: $this->record->getAttribute('draft_content'));
        }
    }

    /**
     * Save editor changes the browser has not sent yet. False when the save failed (the user was told why).
     */
    private function flushPending(): bool
    {
        if ($this->pendingContent === null) {
            return true;
        }

        $result = $this->saveEditor($this->pendingContent, 'manual');

        if (! $result['ok']) {
            Notification::make()->danger()->title($result['message'])->send();
        } else {
            $this->dispatch('content-editor-saved');
        }

        return $result['ok'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadRevisions(): array
    {
        return $this->revisions ??= app(DomainGateway::class)->contentRevisions($this->pageId());
    }

    private function pageId(): string
    {
        return (string) $this->getRecord()->getKey();
    }

    private function version(): int
    {
        return (int) $this->getRecord()->getAttribute('version');
    }
}
