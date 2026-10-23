<?php

namespace App\Filament\Resources\ContentPages\Pages;

use App\Filament\Resources\ContentPages\ContentPagesResource;
use App\Grpc\ContentWriteGateway;
use App\Grpc\DomainGateway;
use App\Models\ContentPageRecord;
use App\Support\ContentErrors;
use App\Support\ContentRevisionDiff;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Sabo\Contracts\PlatformException;

/**
 * Puck editor plus page settings. The editor autosaves the draft body through
 * saveEditor(); the form saves title, slug, SEO and footer settings.
 */
class EditContentPage extends EditRecord
{
    protected static string $resource = ContentPagesResource::class;

    protected string $view = 'filament.resources.content-pages.edit-content-page';

    public ?string $compareLeftId = null;

    public ?string $compareRightId = null;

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
            Action::make('publish')
                ->label(__('admin.resources.content_page.publish'))
                ->color('success')
                ->requiresConfirmation()
                ->action(fn () => $this->change(fn (ContentWriteGateway $gateway): array => $gateway->publish($this->pageId()), __('admin.resources.content_page.publish'))),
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
     * Preview URL on the platform for the current draft, valid for 30 minutes.
     */
    public function previewUrl(): string
    {
        $token = app(DomainGateway::class)->mintContentPreviewToken($this->pageId())['token'];

        return rtrim((string) config('services.platform.url'), '/').'/preview/content/'.rawurlencode($token);
    }

    /**
     * Autosave bridge, called by the editor 2 seconds after the last change.
     *
     * @param  array<string, mixed>  $content  Puck document.
     * @return array{ok: bool, version?: int, message: string}
     */
    public function saveEditor(array $content): array
    {
        $this->authorizeAccess();

        try {
            $row = app(ContentWriteGateway::class)->saveDraft($this->pageId(), $this->version(), ['content' => $content]);
        } catch (PlatformException $e) {
            return ['ok' => false, 'message' => ContentErrors::message($e)];
        }

        $this->record = ContentPageRecord::fromRow($row);

        return ['ok' => true, 'version' => (int) ($row['version'] ?? 0), 'message' => __('admin.resources.content_page.saved')];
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
     * @return list<array{id: string, number: int, kind: string, label: string, created_at: string, note: string}>
     */
    public function revisionRows(): array
    {
        return array_map(fn (array $row): array => [
            'id' => (string) $row['id'],
            'number' => (int) ($row['number'] ?? 0),
            'kind' => (string) ($row['kind'] ?? ''),
            'label' => '#'.($row['number'] ?? 0).' · '.__('admin.states.content_page_revision_kind.'.($row['kind'] ?? 'autosave')),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'note' => (string) ($row['note'] ?? ''),
        ], array_slice($this->loadRevisions(), 0, 40));
    }

    /**
     * @return array{left: array<string, mixed>|null, right: array<string, mixed>|null, seo: list<array<string, mixed>>, blocks: list<array<string, mixed>>}
     */
    public function compareSelected(): array
    {
        $byId = collect($this->loadRevisions())->keyBy(fn (array $row): string => (string) $row['id']);
        $left = $byId->get((string) $this->compareLeftId);
        $right = $byId->get((string) $this->compareRightId);

        return [
            'left' => $left,
            'right' => $right,
            ...($left !== null && $right !== null ? ContentRevisionDiff::compare($left, $right) : ['seo' => [], 'blocks' => []]),
        ];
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

        $this->record = ContentPageRecord::fromRow($row);
        $this->revisions = null;
        $this->fillForm();

        if ($reloadEditor) {
            $this->dispatch('content-editor-reset', content: $this->record->getAttribute('draft_content'));
        }

        Notification::make()->success()->title($title)->send();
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
