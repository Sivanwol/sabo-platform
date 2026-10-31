<?php

namespace Sabo\Contracts\Generated;

/**
 * Generated RPC access list. Do not edit.
 */
final class RpcCatalog
{
    /**
     * @return list<array{service: string, rpc: string, code: int, deadline: int, callers: list<string>}>
     */
    public static function all(): array
    {
        return array (
  0 => 
  array (
    'service' => 'CatalogService',
    'rpc' => 'ListUsers',
    'code' => 6201,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'BACKOFFICE',
    ),
  ),
  1 => 
  array (
    'service' => 'CatalogService',
    'rpc' => 'ListCities',
    'code' => 6202,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'BACKOFFICE',
    ),
  ),
  2 => 
  array (
    'service' => 'CatalogService',
    'rpc' => 'ListPublishedAds',
    'code' => 6203,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'BACKOFFICE',
    ),
  ),
  3 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'List',
    'code' => 6701,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  4 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'Get',
    'code' => 6702,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  5 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'Create',
    'code' => 6703,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  6 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'SaveDraft',
    'code' => 6704,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  7 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'Publish',
    'code' => 6705,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  8 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'Unpublish',
    'code' => 6706,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  9 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'Delete',
    'code' => 6707,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  10 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'ListRevisions',
    'code' => 6708,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  11 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'RestoreRevision',
    'code' => 6709,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  12 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'RepublishRevision',
    'code' => 6710,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  13 => 
  array (
    'service' => 'StaffContentService',
    'rpc' => 'MintPreviewToken',
    'code' => 6711,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  14 => 
  array (
    'service' => 'GuestContentService',
    'rpc' => 'GetPublishedBySlug',
    'code' => 6712,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  15 => 
  array (
    'service' => 'GuestContentService',
    'rpc' => 'GetPreview',
    'code' => 6713,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  16 => 
  array (
    'service' => 'GuestContentService',
    'rpc' => 'SaveDraftFromPreview',
    'code' => 6716,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  17 => 
  array (
    'service' => 'GuestContentService',
    'rpc' => 'ListRevisionsFromPreview',
    'code' => 6717,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  18 => 
  array (
    'service' => 'GuestContentService',
    'rpc' => 'RestoreRevisionFromPreview',
    'code' => 6718,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  19 => 
  array (
    'service' => 'GuestContentService',
    'rpc' => 'ListFooterLinks',
    'code' => 6714,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  20 => 
  array (
    'service' => 'GuestContentService',
    'rpc' => 'GetMarkdown',
    'code' => 6715,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  21 => 
  array (
    'service' => 'StaffDashboardService',
    'rpc' => 'GetUserStats',
    'code' => 6601,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  22 => 
  array (
    'service' => 'FileService',
    'rpc' => 'RegisterFile',
    'code' => 6301,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'PLATFORM_WORKER',
    ),
  ),
  23 => 
  array (
    'service' => 'FileService',
    'rpc' => 'GetFile',
    'code' => 6302,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'PLATFORM_WORKER',
    ),
  ),
  24 => 
  array (
    'service' => 'FileService',
    'rpc' => 'AuthorizeFileView',
    'code' => 6303,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'PLATFORM_WORKER',
    ),
  ),
  25 => 
  array (
    'service' => 'FileService',
    'rpc' => 'MoveFile',
    'code' => 6304,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'PLATFORM_WORKER',
    ),
  ),
  26 => 
  array (
    'service' => 'FileService',
    'rpc' => 'MoveFolder',
    'code' => 6305,
    'deadline' => 10000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'PLATFORM_WORKER',
    ),
  ),
  27 => 
  array (
    'service' => 'FileService',
    'rpc' => 'DeleteFile',
    'code' => 6306,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'PLATFORM_WORKER',
    ),
  ),
  28 => 
  array (
    'service' => 'FileService',
    'rpc' => 'DeleteFolder',
    'code' => 6307,
    'deadline' => 10000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'PLATFORM_WORKER',
    ),
  ),
  29 => 
  array (
    'service' => 'FileService',
    'rpc' => 'ListExpiringPublicFiles',
    'code' => 6308,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'PLATFORM_WORKER',
    ),
  ),
  30 => 
  array (
    'service' => 'FileService',
    'rpc' => 'MarkPublicUrlRenewed',
    'code' => 6309,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'PLATFORM_WORKER',
    ),
  ),
  31 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'Register',
    'code' => 6003,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  32 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'AuthenticateStaff',
    'code' => 6004,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  33 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'SendStaffLoginCode',
    'code' => 6005,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  34 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'VerifyStaffLoginCode',
    'code' => 6006,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  35 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'RequestPasswordReset',
    'code' => 6007,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  36 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'ConfirmPasswordReset',
    'code' => 6008,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  37 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'ChangePassword',
    'code' => 6009,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  38 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'SaveRegistrationDraft',
    'code' => 6010,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  39 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'SendRegistrationCode',
    'code' => 6011,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  40 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'VerifyRegistrationCode',
    'code' => 6012,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  41 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'SelectRegistrationRole',
    'code' => 6013,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  42 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'SendCustomerLoginCode',
    'code' => 6014,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  43 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'VerifyCustomerLoginCode',
    'code' => 6015,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  44 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'GetCustomerSession',
    'code' => 6016,
    'deadline' => 2000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  45 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'LogoutCustomerSession',
    'code' => 6017,
    'deadline' => 2000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  46 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'RecordSmsDelivery',
    'code' => 6018,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  47 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'StopCustomerImpersonation',
    'code' => 6019,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  48 => 
  array (
    'service' => 'IdentityService',
    'rpc' => 'SuspendImpersonatedUser',
    'code' => 6020,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  49 => 
  array (
    'service' => 'MaintenanceService',
    'rpc' => 'ExpireDueAds',
    'code' => 6101,
    'deadline' => 10000,
    'callers' => 
    array (
      0 => 'PLATFORM_WORKER',
    ),
  ),
  50 => 
  array (
    'service' => 'MaintenanceService',
    'rpc' => 'PublishScheduledAds',
    'code' => 6102,
    'deadline' => 10000,
    'callers' => 
    array (
      0 => 'PLATFORM_WORKER',
    ),
  ),
  51 => 
  array (
    'service' => 'MaintenanceService',
    'rpc' => 'CloseApplicantWindows',
    'code' => 6103,
    'deadline' => 10000,
    'callers' => 
    array (
      0 => 'PLATFORM_WORKER',
    ),
  ),
  52 => 
  array (
    'service' => 'MaintenanceService',
    'rpc' => 'ExpireCreditLots',
    'code' => 6104,
    'deadline' => 10000,
    'callers' => 
    array (
      0 => 'PLATFORM_WORKER',
    ),
  ),
  53 => 
  array (
    'service' => 'MaintenanceService',
    'rpc' => 'GrantMonthlyCredits',
    'code' => 6105,
    'deadline' => 10000,
    'callers' => 
    array (
      0 => 'PLATFORM_WORKER',
    ),
  ),
  54 => 
  array (
    'service' => 'MaintenanceService',
    'rpc' => 'ProcessAccountDeletions',
    'code' => 6106,
    'deadline' => 10000,
    'callers' => 
    array (
      0 => 'PLATFORM_WORKER',
    ),
  ),
  55 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'GetHomePayload',
    'code' => 6401,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  56 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'GetCourierPayload',
    'code' => 6402,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  57 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'GetAdvertiserPayload',
    'code' => 6412,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  58 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'ListDeliveries',
    'code' => 6403,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
    ),
  ),
  59 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'ListFaqs',
    'code' => 6404,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  60 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'UpsertFaq',
    'code' => 6405,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  61 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'DeleteFaq',
    'code' => 6406,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  62 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'GetHomeSettings',
    'code' => 6407,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  63 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'UpsertHomeSettings',
    'code' => 6408,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  64 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'ListRecommendations',
    'code' => 6409,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  65 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'UpsertRecommendation',
    'code' => 6410,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  66 => 
  array (
    'service' => 'MarketingService',
    'rpc' => 'DeleteRecommendation',
    'code' => 6411,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  67 => 
  array (
    'service' => 'StaffMarketplaceService',
    'rpc' => 'GetSettings',
    'code' => 6540,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  68 => 
  array (
    'service' => 'StaffMarketplaceService',
    'rpc' => 'SaveSettings',
    'code' => 6541,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  69 => 
  array (
    'service' => 'StaffMarketplaceService',
    'rpc' => 'SimulatePricing',
    'code' => 6542,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  70 => 
  array (
    'service' => 'StaffMarketplaceService',
    'rpc' => 'ModerateAd',
    'code' => 6543,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  71 => 
  array (
    'service' => 'StaffMarketplaceService',
    'rpc' => 'ImproveAdText',
    'code' => 6544,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  72 => 
  array (
    'service' => 'StaffMarketplaceService',
    'rpc' => 'AuthorizeExportDownload',
    'code' => 6545,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  73 => 
  array (
    'service' => 'SeoService',
    'rpc' => 'GetPage',
    'code' => 6001,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'PLATFORM_API',
      1 => 'BACKOFFICE',
    ),
  ),
  74 => 
  array (
    'service' => 'SeoService',
    'rpc' => 'UpsertPage',
    'code' => 6002,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  75 => 
  array (
    'service' => 'StaffResourceService',
    'rpc' => 'List',
    'code' => 6501,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  76 => 
  array (
    'service' => 'StaffResourceService',
    'rpc' => 'Get',
    'code' => 6502,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  77 => 
  array (
    'service' => 'StaffResourceService',
    'rpc' => 'Save',
    'code' => 6503,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  78 => 
  array (
    'service' => 'StaffResourceService',
    'rpc' => 'Delete',
    'code' => 6504,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  79 => 
  array (
    'service' => 'StaffPaymentsService',
    'rpc' => 'AdjustCredits',
    'code' => 6530,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  80 => 
  array (
    'service' => 'StaffPaymentsService',
    'rpc' => 'ImportCouponRecipients',
    'code' => 6531,
    'deadline' => 10000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  81 => 
  array (
    'service' => 'StaffPaymentsService',
    'rpc' => 'OpenPaymentLink',
    'code' => 6532,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  82 => 
  array (
    'service' => 'StaffModerationService',
    'rpc' => 'Suspend',
    'code' => 6520,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  83 => 
  array (
    'service' => 'StaffModerationService',
    'rpc' => 'Release',
    'code' => 6521,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  84 => 
  array (
    'service' => 'StaffModerationService',
    'rpc' => 'Ban',
    'code' => 6522,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  85 => 
  array (
    'service' => 'StaffModerationService',
    'rpc' => 'SendPasswordReset',
    'code' => 6523,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  86 => 
  array (
    'service' => 'StaffModerationService',
    'rpc' => 'SetRole',
    'code' => 6524,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  87 => 
  array (
    'service' => 'StaffModerationService',
    'rpc' => 'CreateUser',
    'code' => 6526,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  88 => 
  array (
    'service' => 'StaffModerationService',
    'rpc' => 'StartImpersonation',
    'code' => 6527,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  89 => 
  array (
    'service' => 'StaffSystemService',
    'rpc' => 'ResolveVehicleDuplicate',
    'code' => 6525,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  90 => 
  array (
    'service' => 'StaffSystemService',
    'rpc' => 'GetSettings',
    'code' => 6620,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  91 => 
  array (
    'service' => 'StaffSystemService',
    'rpc' => 'UpsertSettings',
    'code' => 6621,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  92 => 
  array (
    'service' => 'MailService',
    'rpc' => 'Preview',
    'code' => 5001,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  93 => 
  array (
    'service' => 'MailService',
    'rpc' => 'TestSend',
    'code' => 5002,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  94 => 
  array (
    'service' => 'MailService',
    'rpc' => 'Send',
    'code' => 5009,
    'deadline' => 15000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
      1 => 'PLATFORM_API',
    ),
  ),
  95 => 
  array (
    'service' => 'CacheService',
    'rpc' => 'Invalidate',
    'code' => 5003,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  96 => 
  array (
    'service' => 'CacheService',
    'rpc' => 'InvalidateMarketing',
    'code' => 5006,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  97 => 
  array (
    'service' => 'CacheService',
    'rpc' => 'InvalidateTags',
    'code' => 5007,
    'deadline' => 5000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  98 => 
  array (
    'service' => 'FileUrlService',
    'rpc' => 'Sign',
    'code' => 5008,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  99 => 
  array (
    'service' => 'JobService',
    'rpc' => 'ListFailed',
    'code' => 5004,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
  100 => 
  array (
    'service' => 'ContentService',
    'rpc' => 'CreatePreviewToken',
    'code' => 5005,
    'deadline' => 3000,
    'callers' => 
    array (
      0 => 'BACKOFFICE',
    ),
  ),
);
    }
}
