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
  4 => 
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
  5 => 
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
  6 => 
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
  7 => 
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
  8 => 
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
  9 => 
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
  10 => 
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
  11 => 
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
  12 => 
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
  13 => 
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
  14 => 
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
  15 => 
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
  16 => 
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
  17 => 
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
  18 => 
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
  19 => 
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
  20 => 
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
  21 => 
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
  22 => 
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
  23 => 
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
  24 => 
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
  25 => 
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
  26 => 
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
  27 => 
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
  28 => 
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
  29 => 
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
  30 => 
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
  31 => 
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
  32 => 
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
  33 => 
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
  34 => 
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
  35 => 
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
  36 => 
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
  37 => 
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
  38 => 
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
