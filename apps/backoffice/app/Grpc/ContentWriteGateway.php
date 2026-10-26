<?php

namespace App\Grpc;

/**
 * Content page mutations. Every write purges the `content` cache tag in platform-api
 * (which also revalidates Next.js), so a published change or a footer edit is live at once.
 */
final class ContentWriteGateway
{
    public function __construct(
        private readonly DomainGateway $domain,
        private readonly PlatformApiGateway $platformApi,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function create(string $title, string $slug = ''): array
    {
        return $this->write('Create', ['title' => $title, 'slug' => $slug]);
    }

    /**
     * Fields left out keep their stored value on the domain. `version` is the optimistic lock.
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function saveDraft(string $id, int $version, array $fields): array
    {
        return $this->write('SaveDraft', ['id' => $id, 'version' => $version, ...$fields]);
    }

    /**
     * @return array<string, mixed>
     */
    public function publish(string $id): array
    {
        return $this->write('Publish', ['id' => $id]);
    }

    /**
     * @return array<string, mixed>
     */
    public function unpublish(string $id): array
    {
        return $this->write('Unpublish', ['id' => $id]);
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(string $id): array
    {
        return $this->write('Delete', ['id' => $id]);
    }

    /**
     * @return array<string, mixed>
     */
    public function restoreRevision(string $pageId, string $revisionId): array
    {
        return $this->write('RestoreRevision', ['page_id' => $pageId, 'revision_id' => $revisionId]);
    }

    /**
     * @return array<string, mixed>
     */
    public function republishRevision(string $pageId, string $revisionId): array
    {
        return $this->write('RepublishRevision', ['page_id' => $pageId, 'revision_id' => $revisionId]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function write(string $rpc, array $payload): array
    {
        $result = $this->domain->staffContent($rpc, $payload);
        $this->platformApi->invalidateTags(['content']);

        return $result;
    }
}
