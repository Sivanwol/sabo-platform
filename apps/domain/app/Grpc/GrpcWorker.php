<?php

namespace App\Grpc;

/**
 * RoadRunner entry. HTTP is off. Each RPC goes through the caller guard, then a handler.
 */
final class GrpcWorker
{
    public function __construct(
        private readonly CallerGuard $callers = new CallerGuard,
        private readonly CatalogHandler $catalog = new CatalogHandler,
        private readonly FileHandler $files = new FileHandler,
        private readonly IdentityHandler $identity = new IdentityHandler,
        private readonly MarketingHandler $marketing = new MarketingHandler,
    ) {}

    /**
     * Dispatch one RPC. Unknown methods return null.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    public function handle(string $service, string $rpc, string $caller, array $payload): ?array
    {
        $this->callers->allow($service, $rpc, $caller);

        if ($service === 'SeoService' && $rpc === 'GetPage') {
            return $this->catalog->seoGet((string) ($payload['key'] ?? ''));
        }

        if ($service === 'SeoService' && $rpc === 'UpsertPage') {
            return $this->catalog->seoUpsert($payload);
        }

        $lists = [
            'ListUsers' => ['users', 'name'],
            'ListCities' => ['cities', 'name'],
            'ListPublishedAds' => ['published_ads', 'title'],
        ];
        if ($service === 'CatalogService' && isset($lists[$rpc])) {
            return $this->catalog->listTable($lists[$rpc][0], $lists[$rpc][1]);
        }

        if ($service === 'FileService') {
            return match ($rpc) {
                'RegisterFile' => $this->files->register($payload),
                'GetFile' => $this->files->get($payload),
                'AuthorizeFileView' => $this->files->authorizeView($payload),
                'MoveFile' => $this->files->move($payload),
                'MoveFolder' => $this->files->moveFolder($payload),
                'DeleteFile' => $this->files->deleteFile($payload),
                'DeleteFolder' => $this->files->deleteFolder($payload),
                'ListExpiringPublicFiles' => $this->files->listExpiringPublic($payload),
                'MarkPublicUrlRenewed' => $this->files->markRenewed($payload),
                default => null,
            };
        }

        if ($service === 'IdentityService') {
            return match ($rpc) {
                'AuthenticateStaff' => $this->identity->authenticateStaff($payload),
                default => null,
            };
        }

        if ($service === 'MarketingService') {
            return match ($rpc) {
                'GetHomePayload' => $this->marketing->getHomePayload($payload),
                'GetCourierPayload' => $this->marketing->getCourierPayload($payload),
                'ListDeliveries' => $this->marketing->listDeliveries($payload),
                'ListFaqs' => $this->marketing->listFaqs($payload),
                'UpsertFaq' => $this->marketing->upsertFaq($payload),
                'DeleteFaq' => $this->marketing->deleteFaq($payload),
                'GetHomeSettings' => $this->marketing->getHomeSettings(),
                'UpsertHomeSettings' => $this->marketing->upsertHomeSettings($payload),
                'ListRecommendations' => $this->marketing->listRecommendations(),
                'UpsertRecommendation' => $this->marketing->upsertRecommendation($payload),
                'DeleteRecommendation' => $this->marketing->deleteRecommendation($payload),
                default => null,
            };
        }

        return ['accepted' => true];
    }
}
