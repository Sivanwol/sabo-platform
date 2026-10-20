<?php

namespace Sabo\Contracts\Generated;

/**
 * Generated from packages/contracts/proto. Do not edit.
 */
enum ServiceCode: int
{
    case Unspecified = 0;
    case GuestSeoPageShow = 1001;
    case GuestRegisterEsekStart = 1003;
    case GuestRegisterShaliachStart = 1004;
    case GuestMarketingHomeShow = 1005;
    case GuestMarketingCourierShow = 1006;
    case GuestMarketingDeliveriesList = 1007;
    case GuestContentPageShow = 1100;
    case GuestRouteMap = 1101;
    case GuestFooter = 1102;
    case ShaliachNotificationsList = 2104;
    case FilesStore = 2105;
    case EsekAdsList = 3001;
    case StaffCacheInvalidate = 4001;
    case StaffPreview = 4002;
    case WebhookPayment = 9001;
    case PlatformMailPreview = 5001;
    case PlatformMailTestSend = 5002;
    case PlatformCacheInvalidate = 5003;
    case PlatformJobsListFailed = 5004;
    case PlatformContentPreviewToken = 5005;
    case PlatformCacheInvalidateMarketing = 5006;
    case DomainSeoGet = 6001;
    case DomainSeoUpsert = 6002;
    case DomainIdentityRegister = 6003;
    case DomainStaffLogin = 6004;
    case DomainExpireDueAds = 6101;
    case DomainPublishScheduledAds = 6102;
    case DomainCloseApplicantWindows = 6103;
    case DomainExpireCreditLots = 6104;
    case DomainGrantMonthlyCredits = 6105;
    case DomainProcessAccountDeletions = 6106;
    case DomainListUsers = 6201;
    case DomainListCities = 6202;
    case DomainListPublishedAds = 6203;
    case DomainFileRegister = 6301;
    case DomainFileGet = 6302;
    case DomainFileAuthorizeView = 6303;
    case DomainFileMove = 6304;
    case DomainFileMoveFolder = 6305;
    case DomainFileDelete = 6306;
    case DomainFileDeleteFolder = 6307;
    case DomainFileListExpiringPublic = 6308;
    case DomainFileMarkRenewed = 6309;
    case DomainMarketingHomeGet = 6401;
    case DomainMarketingCourierGet = 6402;
    case DomainMarketingDeliveriesList = 6403;
    case DomainMarketingFaqList = 6404;
    case DomainMarketingFaqUpsert = 6405;
    case DomainMarketingFaqDelete = 6406;
    case DomainMarketingHomeSettingsGet = 6407;
    case DomainMarketingHomeSettingsUpsert = 6408;
    case DomainMarketingRecommendationList = 6409;
    case DomainMarketingRecommendationUpsert = 6410;
    case DomainMarketingRecommendationDelete = 6411;
}
