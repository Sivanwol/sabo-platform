<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\FileUploadController;
use App\Http\Controllers\MarketingController;
use App\Support\RespondsWithEnvelope;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\ServiceCode;

Route::middleware('guard:guest')->group(function () {
    Route::post('auth/register/draft', [AuthController::class, 'saveRegistrationDraft'])->service(ServiceCode::GuestRegisterDraftSave)->name('guest.auth.register.draft');
    Route::post('auth/register/send-code', [AuthController::class, 'sendRegistrationCode'])->service(ServiceCode::GuestRegisterSendCode)->name('guest.auth.register.send-code');
    Route::post('auth/register/verify-code', [AuthController::class, 'verifyRegistrationCode'])->service(ServiceCode::GuestRegisterVerifyCode)->name('guest.auth.register.verify-code');
    Route::post('auth/register/role', [AuthController::class, 'selectRegistrationRole'])->service(ServiceCode::GuestRegisterSelectRole)->name('guest.auth.register.role');
    Route::post('auth/login/send-code', [AuthController::class, 'sendLoginCode'])->service(ServiceCode::GuestAuthLoginSendCode)->name('guest.auth.login.send-code');
    Route::post('auth/login/verify-code', [AuthController::class, 'verifyLoginCode'])->service(ServiceCode::GuestAuthLoginVerifyCode)->name('guest.auth.login.verify-code');
    Route::get('auth/session', [AuthController::class, 'showSession'])->service(ServiceCode::GuestAuthSessionShow)->name('guest.auth.session');
    Route::post('auth/logout', [AuthController::class, 'logout'])->service(ServiceCode::GuestAuthLogout)->name('guest.auth.logout');
    Route::post('auth/impersonation/stop', [AuthController::class, 'stopImpersonation'])->service(ServiceCode::GuestAuthImpersonateStop)->name('guest.auth.impersonation.stop');
    Route::post('auth/impersonation/suspend', [AuthController::class, 'suspendImpersonation'])->service(ServiceCode::GuestAuthImpersonateSuspend)->name('guest.auth.impersonation.suspend');

    Route::get('seo/pages/{key}', function (string $key, DomainClient $domain) {
        try {
            $row = $domain->call('SeoService', 'GetPage', 'PLATFORM_API', ['key' => $key]);
        } catch (ProviderFailed $e) {
            // ponytail: missing seo_pages (or domain down) must not 503 marketing pages
            Log::warning('SEO page provider unavailable', ['key' => $key, 'message' => $e->getMessage()]);
            $row = [];
        }

        return RespondsWithEnvelope::json(ServiceCode::GuestSeoPageShow, [
            'key' => $row['key'] ?? $key,
            'title' => $row['title'] ?? '',
            'description' => $row['description'] ?? '',
            'keywords' => $row['keywords'] ?? '',
            'canonical' => $row['canonical'] ?? '',
            'robots' => $row['robots'] ?? '',
            'og_title' => $row['og_title'] ?? '',
            'og_description' => $row['og_description'] ?? '',
            'og_image' => $row['og_image'] ?? '',
            'twitter_card' => $row['twitter_card'] ?? '',
        ]);
    })->service(ServiceCode::GuestSeoPageShow)->name('guest.seo.show');

    Route::get('marketing/home', [MarketingController::class, 'home'])->service(ServiceCode::GuestMarketingHomeShow)->name('guest.marketing.home');
    Route::get('marketing/couriers', [MarketingController::class, 'couriers'])->service(ServiceCode::GuestMarketingCourierShow)->name('guest.marketing.couriers');
    Route::get('marketing/advertiser', [MarketingController::class, 'advertiser'])->service(ServiceCode::GuestMarketingAdvertiserShow)->name('guest.marketing.advertiser');
    Route::get('marketing/deliveries', [MarketingController::class, 'deliveries'])->service(ServiceCode::GuestMarketingDeliveriesList)->name('guest.marketing.deliveries');

    Route::get('content/pages/{slug}', [ContentController::class, 'show'])->service(ServiceCode::GuestContentPageShow)->name('guest.content.show');
    Route::get('content/pages/{slug}/markdown', [ContentController::class, 'markdown'])->service(ServiceCode::GuestContentPageMarkdown)->name('guest.content.markdown');
    Route::get('content/footer', [ContentController::class, 'footer'])->service(ServiceCode::GuestFooter)->name('guest.content.footer');
    Route::get('content/preview/{token}', [ContentController::class, 'preview'])->service(ServiceCode::GuestContentPagePreview)->name('guest.content.preview');
    Route::put('content/preview/{token}/draft', [ContentController::class, 'savePreviewDraft'])->middleware('throttle:content-draft-save')->service(ServiceCode::GuestContentPagePreviewSave)->name('guest.content.preview.save');
    Route::get('content/preview/{token}/revisions', [ContentController::class, 'previewRevisions'])->service(ServiceCode::GuestContentPagePreviewRevisions)->name('guest.content.preview.revisions');
    Route::post('content/preview/{token}/revisions/{revisionId}/restore', [ContentController::class, 'restorePreviewRevision'])->middleware('throttle:content-draft-save')->service(ServiceCode::GuestContentPagePreviewRestore)->name('guest.content.preview.restore');

    Route::post('register/esek', function () {
        return RespondsWithEnvelope::json(ServiceCode::GuestRegisterEsekStart, [
            'landing_page_key' => 'home',
        ]);
    })->service(ServiceCode::GuestRegisterEsekStart)->name('guest.register.esek');
});

Route::middleware('guard:esek')->group(function () {
    Route::get('esek/ads', function (DomainClient $domain) {
        $guard = request()->attributes->get('guard');
        if ($guard !== 'esek') {
            throw new Forbidden;
        }
        $rows = $domain->call('CatalogService', 'ListPublishedAds', 'PLATFORM_API', []);

        return RespondsWithEnvelope::json(ServiceCode::EsekAdsList, $rows);
    })->service(ServiceCode::EsekAdsList)->name('esek.ads');
});

Route::middleware('guard:shaliach')->group(function () {
    Route::get('shaliach/notifications', function (DomainClient $domain) {
        $rows = $domain->call('CatalogService', 'ListUsers', 'PLATFORM_API', []);

        return RespondsWithEnvelope::json(ServiceCode::ShaliachNotificationsList, $rows);
    })->service(ServiceCode::ShaliachNotificationsList)->name('shaliach.notifications');
});

Route::middleware('guard:staff')->group(function () {
    Route::post('staff/cache/invalidate', function () {
        return RespondsWithEnvelope::json(ServiceCode::StaffCacheInvalidate, ['removed' => 0]);
    })->service(ServiceCode::StaffCacheInvalidate)->name('staff.cache.invalidate');
});

Route::middleware(['any-guard:esek,shaliach,staff'])->group(function () {
    Route::post('files', [FileUploadController::class, 'store'])->service(ServiceCode::FilesStore)->name('files.store');
});

Route::post('webhooks/payments', function () {
    return RespondsWithEnvelope::json(ServiceCode::WebhookPayment, ['accepted' => true]);
})->service(ServiceCode::WebhookPayment)->name('webhooks.payment');
