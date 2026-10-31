<?php

namespace App\Grpc;

use App\Support\CurrentStaffActor;
use Sabo\Contracts\Staff\StaffActor;

/**
 * RoadRunner entry. HTTP is off. Each RPC goes through the caller guard, then a handler.
 */
final class GrpcWorker
{
    public function __construct(
        private readonly CallerGuard $callers = new CallerGuard,
        private readonly CatalogHandler $catalog = new CatalogHandler,
        private readonly ContentHandler $content = new ContentHandler,
        private readonly DashboardHandler $dashboard = new DashboardHandler,
        private readonly FileHandler $files = new FileHandler,
        private readonly IdentityHandler $identity = new IdentityHandler,
        private readonly MarketingHandler $marketing = new MarketingHandler,
        private readonly MarketplaceHandler $marketplace = new MarketplaceHandler,
        private readonly StaffModerationHandler $staffModeration = new StaffModerationHandler,
        private readonly StaffResourceHandler $staffResources = new StaffResourceHandler,
        private readonly StaffSystemHandler $staffSystem = new StaffSystemHandler,
        private readonly StaffPaymentsHandler $staffPayments = new StaffPaymentsHandler,
    ) {}

    /**
     * Dispatch one RPC. Unknown methods return null.
     *
     * @param  array<string, mixed>  $payload
     * @param  array{user_id?: mixed, roles?: mixed}|null  $actor
     * @return array<string, mixed>|null
     */
    public function handle(string $service, string $rpc, string $caller, array $payload, ?array $actor = null): ?array
    {
        $staffActor = StaffActor::tryFrom($actor);
        CurrentStaffActor::set($staffActor);
        try {
            return $this->dispatch($service, $rpc, $caller, $payload, $staffActor);
        } finally {
            CurrentStaffActor::clear();
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function dispatch(string $service, string $rpc, string $caller, array $payload, ?StaffActor $staffActor): ?array
    {
        $this->callers->allow($service, $rpc, $caller, $staffActor);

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
                'SendStaffLoginCode' => $this->identity->sendStaffLoginCode($payload),
                'VerifyStaffLoginCode' => $this->identity->verifyStaffLoginCode($payload),
                'RequestPasswordReset' => $this->identity->requestPasswordReset($payload),
                'ConfirmPasswordReset' => $this->identity->confirmPasswordReset($payload),
                'ChangePassword' => $this->identity->changePassword($payload),
                'SaveRegistrationDraft' => $this->identity->saveRegistrationDraft($payload),
                'SendRegistrationCode' => $this->identity->sendRegistrationCode($payload),
                'VerifyRegistrationCode' => $this->identity->verifyRegistrationCode($payload),
                'SelectRegistrationRole' => $this->identity->selectRegistrationRole($payload),
                'SendCustomerLoginCode' => $this->identity->sendCustomerLoginCode($payload),
                'VerifyCustomerLoginCode' => $this->identity->verifyCustomerLoginCode($payload),
                'GetCustomerSession' => $this->identity->getCustomerSession($payload),
                'LogoutCustomerSession' => $this->identity->logoutCustomerSession($payload),
                'RecordSmsDelivery' => $this->identity->recordSmsDelivery($payload),
                'StopCustomerImpersonation' => $this->identity->stopCustomerImpersonation($payload),
                'SuspendImpersonatedUser' => $this->identity->suspendImpersonatedUser($payload),
                default => null,
            };
        }

        if ($service === 'MarketingService') {
            return match ($rpc) {
                'GetHomePayload' => $this->marketing->getHomePayload($payload),
                'GetCourierPayload' => $this->marketing->getCourierPayload($payload),
                'GetAdvertiserPayload' => $this->marketing->getAdvertiserPayload($payload),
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

        if ($service === 'StaffPaymentsService') {
            return match ($rpc) {
                'AdjustCredits' => $this->staffPayments->adjustCredits($payload),
                'ImportCouponRecipients' => $this->staffPayments->importCouponRecipients($payload),
                'OpenPaymentLink' => $this->staffPayments->openPaymentLink($payload),
                default => null,
            };
        }

        if ($service === 'StaffMarketplaceService') {
            return match ($rpc) {
                'GetSettings' => $this->marketplace->getSettings(),
                'SaveSettings' => $this->marketplace->saveSettings($payload),
                'SimulatePricing' => $this->marketplace->simulatePricing($payload),
                'ModerateAd' => $this->marketplace->moderateAd($payload),
                'ImproveAdText' => $this->marketplace->improveAdText($payload),
                'AuthorizeExportDownload' => $this->marketplace->authorizeExportDownload($payload),
                default => null,
            };
        }

        if ($service === 'StaffResourceService') {
            return match ($rpc) {
                'List' => $this->staffResources->list($payload),
                'Get' => $this->staffResources->get($payload),
                'Save' => $this->staffResources->save($payload),
                'Delete' => $this->staffResources->delete($payload),
                default => null,
            };
        }

        if ($service === 'StaffModerationService') {
            return match ($rpc) {
                'Suspend' => $this->staffModeration->suspend($payload),
                'Release' => $this->staffModeration->release($payload),
                'Ban' => $this->staffModeration->ban($payload),
                'SendPasswordReset' => $this->staffModeration->sendPasswordReset($payload),
                'SetRole' => $this->staffModeration->setRole($payload),
                'CreateUser' => $this->staffModeration->createUser($payload),
                'StartImpersonation' => $this->staffModeration->startImpersonation($payload),
                default => null,
            };
        }

        if ($service === 'StaffSystemService') {
            return match ($rpc) {
                'ResolveVehicleDuplicate' => $this->staffSystem->resolveVehicleDuplicate($payload),
                'GetSettings' => $this->staffSystem->getSettings($payload),
                'UpsertSettings' => $this->staffSystem->upsertSettings($payload),
                default => null,
            };
        }

        if ($service === 'StaffContentService') {
            return match ($rpc) {
                'List' => $this->content->list($payload),
                'Get' => $this->content->get($payload),
                'Create' => $this->content->create($payload),
                'SaveDraft' => $this->content->saveDraft($payload),
                'Publish' => $this->content->publish($payload),
                'Unpublish' => $this->content->unpublish($payload),
                'Delete' => $this->content->delete($payload),
                'ListRevisions' => $this->content->listRevisions($payload),
                'RestoreRevision' => $this->content->restoreRevision($payload),
                'RepublishRevision' => $this->content->republishRevision($payload),
                'MintPreviewToken' => $this->content->mintPreviewToken($payload),
                default => null,
            };
        }

        if ($service === 'GuestContentService') {
            return match ($rpc) {
                'GetPublishedBySlug' => $this->content->getPublishedBySlug($payload),
                'GetPreview' => $this->content->getPreview($payload),
                'SaveDraftFromPreview' => $this->content->saveDraftFromPreview($payload),
                'ListRevisionsFromPreview' => $this->content->listRevisionsFromPreview($payload),
                'RestoreRevisionFromPreview' => $this->content->restoreRevisionFromPreview($payload),
                'ListFooterLinks' => $this->content->listFooterLinks(),
                'GetMarkdown' => $this->content->getMarkdown($payload),
                default => null,
            };
        }

        if ($service === 'StaffDashboardService') {
            return match ($rpc) {
                'GetUserStats' => $this->dashboard->getUserStats(),
                default => null,
            };
        }

        return ['accepted' => true];
    }
}
