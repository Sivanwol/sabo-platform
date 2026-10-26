<?php

namespace App\Grpc;

use App\Domain\Content\ContentPageService;
use App\Enums\ContentPageStatus;
use App\Models\ContentPage;
use App\Models\ContentPageRevision;
use App\Models\User;
use App\Support\CurrentStaffActor;
use App\Support\StaffAuthorizer;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\NotFound;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\Staff\StaffActor;

/**
 * Staff CMS for content pages and the public reads platform-api caches.
 * Staff reads need any staff role; every write needs admin and above.
 */
final class ContentHandler
{
    private const MAX_PER_PAGE = 100;

    public function __construct(
        private readonly ContentPageService $pages = new ContentPageService,
        private readonly StaffAuthorizer $staff = new StaffAuthorizer,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function list(array $payload): array
    {
        $this->staff->requireStaff(CurrentStaffActor::require());
        $query = ContentPage::query()->orderByDesc('updated_at')->orderByDesc('id');

        $status = ContentPageStatus::tryFrom((string) ($payload['status'] ?? ''));
        if ($status !== null) {
            $query->where('status', $status->value);
        }

        $search = trim((string) ($payload['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('slug', 'like', $like));
        }

        $perPage = min(max((int) ($payload['records_per_page'] ?? 25), 1), self::MAX_PER_PAGE);
        $page = $query->with('publishedRevision')->paginate($perPage, ['*'], 'page', max((int) ($payload['page'] ?? 1), 1));

        return [
            'data' => $page->getCollection()->map(fn (ContentPage $row): array => $this->present($row, withDraft: false))->values()->all(),
            'total' => $page->total(),
            'per_page' => $page->perPage(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function get(array $payload): array
    {
        $this->staff->requireStaff(CurrentStaffActor::require());

        return $this->present($this->find($payload['id'] ?? null));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $page = $this->pages->createDraft([
            'title' => (string) ($payload['title'] ?? ''),
            'slug' => (string) ($payload['slug'] ?? ''),
        ], $actor);
        $this->staff->log($actor, 'content.page.created', $page, ['id' => $page->id, 'slug' => $page->slug]);

        return $this->present($page);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveDraft(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $page = $this->find($payload['id'] ?? null);

        $input = [];
        foreach (['title', 'slug', 'content', 'seo', 'show_in_footer', 'footer_label', 'footer_order', 'version', 'note', 'revision_kind'] as $key) {
            if (array_key_exists($key, $payload)) {
                $input[$key] = $payload[$key];
            }
        }
        $saved = $this->pages->saveDraft($page, $input, $actor);
        $this->staff->log($actor, 'content.page.draft_saved', $saved, ['id' => $saved->id, 'version' => $saved->version]);

        return $this->present($saved);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function publish(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $page = $this->pages->publish($this->find($payload['id'] ?? null), $actor, filled($payload['note'] ?? null) ? (string) $payload['note'] : null);
        $this->staff->log($actor, 'content.page.published', $page, ['id' => $page->id, 'slug' => $page->slug]);

        return $this->present($page);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function unpublish(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $page = $this->pages->unpublish($this->find($payload['id'] ?? null), $actor);
        $this->staff->log($actor, 'content.page.unpublished', $page, ['id' => $page->id, 'slug' => $page->slug]);

        return $this->present($page);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{deleted: bool}
     */
    public function delete(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $page = ContentPage::query()->find((int) ($payload['id'] ?? 0));
        if ($page === null) {
            return ['deleted' => false];
        }
        $this->staff->log($actor, 'content.page.deleted', $page, ['id' => $page->id, 'slug' => $page->slug]);
        $this->pages->delete($page);

        return ['deleted' => true];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{items: list<array<string, mixed>>}
     */
    public function listRevisions(array $payload): array
    {
        $this->staff->requireStaff(CurrentStaffActor::require());
        $page = $this->find($payload['id'] ?? null);

        return [
            'items' => $page->revisions()->get()->map(fn (ContentPageRevision $row): array => $this->presentRevision($row))->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function restoreRevision(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $page = $this->find($payload['page_id'] ?? null);
        $restored = $this->pages->restoreRevision($page, $this->findRevision($page, $payload['revision_id'] ?? null), $actor);
        $this->staff->log($actor, 'content.page.revision_restored', $restored, ['id' => $restored->id, 'revision_id' => (int) $payload['revision_id']]);

        return $this->present($restored);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function republishRevision(array $payload): array
    {
        $actor = $this->staff->requireCanMutateAds(CurrentStaffActor::require());
        $page = $this->find($payload['page_id'] ?? null);
        $published = $this->pages->republishRevision($page, $this->findRevision($page, $payload['revision_id'] ?? null), $actor);
        $this->staff->log($actor, 'content.page.revision_republished', $published, ['id' => $published->id, 'revision_id' => (int) $payload['revision_id']]);

        return $this->present($published);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{token: string, expires_at: string}
     */
    public function mintPreviewToken(array $payload): array
    {
        $mode = filled($payload['mode'] ?? null) ? (string) $payload['mode'] : 'view';
        $actor = CurrentStaffActor::require();
        $user = $mode === 'edit' ? $this->staff->requireCanMutateAds($actor) : $this->staff->requireStaff($actor);

        return $this->pages->mintPreviewToken($this->find($payload['id'] ?? null), $mode, $mode === 'edit' ? $user : null);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function getPublishedBySlug(array $payload): array
    {
        $page = $this->pages->findPublishedBySlug(trim((string) ($payload['slug'] ?? '')));
        if ($page === null) {
            return ['found' => false];
        }

        return [
            'found' => true,
            'id' => (string) $page->id,
            'title' => $page->title,
            'slug' => $page->slug,
            'updated_at' => $page->updated_at?->toAtomString() ?? '',
            'content' => $this->pages->renderableContent($page->liveContent()),
            'seo' => $page->resolveSeo(),
            'published_at' => $page->published_at?->toAtomString() ?? '',
            'preview' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function getPreview(array $payload): array
    {
        $token = $this->pages->decodePreviewToken((string) ($payload['token'] ?? ''));
        if ($token === null) {
            return ['found' => false];
        }

        $editable = $token['editable'];
        if ($editable) {
            try {
                $this->tokenActor($token);
            } catch (PermissionDenied|Forbidden) {
                $editable = false;
            }
        }

        return $this->presentPreview($token['page'], $editable);
    }

    /**
     * Save only the Puck content through an edit token. The staff user is re-authorized on every save.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveDraftFromPreview(array $payload): array
    {
        $token = $this->pages->decodePreviewToken((string) ($payload['token'] ?? ''));
        if ($token === null || ! $token['editable']) {
            throw new PermissionDenied;
        }

        $actor = $this->tokenActor($token);
        $input = ['version' => (int) ($payload['version'] ?? 0), 'revision_kind' => $payload['revision_kind'] ?? null];
        if (array_key_exists('content', $payload)) {
            $input['content'] = $payload['content'];
        }

        $saved = $this->pages->saveDraft($token['page'], $input, $actor);
        $this->staff->log($actor, 'content.page.draft_saved', $saved, ['id' => $saved->id, 'version' => $saved->version, 'source' => 'live']);

        return $this->presentPreview($saved, true);
    }

    /**
     * Revision list behind a preview token (view or edit). Content is sanitized for the canvas.
     *
     * @param  array<string, mixed>  $payload
     * @return array{found: bool, items?: list<array<string, mixed>>}
     */
    public function listRevisionsFromPreview(array $payload): array
    {
        $token = $this->pages->decodePreviewToken((string) ($payload['token'] ?? ''));
        if ($token === null) {
            return ['found' => false];
        }

        return [
            'found' => true,
            'items' => $token['page']->revisions()->get()->map(
                fn (ContentPageRevision $row): array => $this->presentRevisionForPreview($row),
            )->all(),
        ];
    }

    /**
     * Restore a revision through an edit token. Creates a new restore revision; nothing is deleted.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function restoreRevisionFromPreview(array $payload): array
    {
        $token = $this->pages->decodePreviewToken((string) ($payload['token'] ?? ''));
        if ($token === null || ! $token['editable']) {
            throw new PermissionDenied;
        }

        $actor = $this->tokenActor($token);
        $page = $token['page'];
        $restored = $this->pages->restoreRevision(
            $page,
            $this->findRevision($page, $payload['revision_id'] ?? null),
            $actor,
        );
        $this->staff->log($actor, 'content.page.revision_restored', $restored, [
            'id' => $restored->id,
            'revision_id' => (int) ($payload['revision_id'] ?? 0),
            'source' => 'live',
        ]);

        return $this->presentPreview($restored, true);
    }

    /**
     * @return array{links: list<array{label: string, href: string}>, contact: array{email: string|null, phone: string|null}}
     */
    public function listFooterLinks(): array
    {
        return $this->pages->footerPayload();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{found: bool, markdown?: string}
     */
    public function getMarkdown(array $payload): array
    {
        $page = $this->pages->findPublishedBySlug(trim((string) ($payload['slug'] ?? '')));
        if ($page === null) {
            return ['found' => false];
        }

        return [
            'found' => true,
            'markdown' => $this->pages->toMarkdown($page->title, $this->pages->renderableContent($page->liveContent())),
        ];
    }

    /**
     * The staff user behind an edit token, only while they may still mutate content.
     *
     * @param  array{actor_id: string|null}  $token
     */
    private function tokenActor(array $token): User
    {
        $user = User::query()->find((string) $token['actor_id']) ?? throw new PermissionDenied;
        $roles = $user->getRoleNames()->map(fn ($name): string => (string) $name)->all();

        return $this->staff->requireCanMutateAds(new StaffActor((string) $user->id, $roles));
    }

    /**
     * @return array<string, mixed>
     */
    private function presentPreview(ContentPage $page, bool $editable): array
    {
        return [
            'found' => true,
            'id' => (string) $page->id,
            'title' => $page->title,
            'slug' => $page->slug,
            'updated_at' => $page->updated_at?->toAtomString() ?? '',
            'content' => $this->pages->renderableContent($page->draft_content ?? ContentPage::emptyPuckData()),
            'seo' => [...$page->resolveSeo($page->draft_seo ?? []), 'noindex' => true],
            'published_at' => '',
            'preview' => true,
            'version' => $page->version,
            'editable' => $editable,
        ];
    }

    private function find(mixed $id): ContentPage
    {
        return ContentPage::query()->with('publishedRevision')->find((int) $id) ?? throw new NotFound;
    }

    private function findRevision(ContentPage $page, mixed $id): ContentPageRevision
    {
        return $page->revisions()->whereKey((int) $id)->first() ?? throw new NotFound;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(ContentPage $page, bool $withDraft = true): array
    {
        $row = [
            'id' => (string) $page->id,
            'title' => $page->title,
            'slug' => $page->slug,
            'status' => $page->status->value,
            'published_revision_id' => $page->published_revision_id === null ? '' : (string) $page->published_revision_id,
            'published_at' => $page->published_at?->toAtomString() ?? '',
            'show_in_footer' => $page->show_in_footer,
            'footer_label' => (string) $page->footer_label,
            'footer_order' => $page->footer_order,
            'version' => $page->version,
            'has_unpublished_changes' => $page->hasUnpublishedChanges(),
            'updated_by_user_id' => (string) $page->updated_by_user_id,
            'updated_at' => $page->updated_at?->toAtomString() ?? '',
        ];

        if ($withDraft) {
            $row['draft_content'] = $page->draft_content ?? ContentPage::emptyPuckData();
            $row['draft_seo'] = $page->draft_seo ?? ContentPage::emptySeo($page->title);
        }

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function presentRevision(ContentPageRevision $revision): array
    {
        return [
            'id' => (string) $revision->id,
            'number' => $revision->number,
            'kind' => $revision->kind->value,
            'title' => $revision->title,
            'slug' => $revision->slug,
            'content' => $revision->content,
            'seo' => $revision->seo,
            'note' => (string) $revision->note,
            'restored_from_number' => (int) $revision->restored_from_number,
            'created_by_user_id' => (string) $revision->created_by_user_id,
            'created_at' => $revision->created_at?->toAtomString() ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentRevisionForPreview(ContentPageRevision $revision): array
    {
        $row = $this->presentRevision($revision);
        $row['content'] = $this->pages->renderableContent(
            is_array($revision->content) ? $revision->content : ContentPage::emptyPuckData(),
        );

        return $row;
    }
}
