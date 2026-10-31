<?php

namespace App\Http\Controllers;

use App\Mail\TemplatedMailSender;
use App\Sms\SmsSender;
use App\Support\RespondsWithEnvelope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\PermissionDenied;
use Sabo\Contracts\ServiceCode;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Passwordless registration + login HTTP surface. Domain owns OTP; this app delivers.
 */
final class AuthController extends Controller
{
    private const SessionCookie = 'sabo_session';

    private const SessionMaxAge = 604800;

    public function __construct(
        private readonly DomainClient $domain,
        private readonly SmsSender $sms,
        private readonly TemplatedMailSender $mail,
    ) {}

    public function saveRegistrationDraft(Request $request): JsonResponse
    {
        $input = $request->validate([
            'registration_source' => ['required', 'string', 'in:shaliach,esek'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'max:255'],
            'birth_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'gender' => ['sometimes', 'nullable', 'string', 'in:male,female,other'],
            'address_line' => ['sometimes', 'nullable', 'string', 'max:500'],
            'terms_accepted' => ['sometimes', 'boolean'],
            'marketing_opt_in' => ['sometimes', 'boolean'],
            'step' => ['sometimes', 'integer', 'min:1', 'max:4'],
        ]);

        $data = $this->domain->call('IdentityService', 'SaveRegistrationDraft', 'PLATFORM_API', [
            'registration_source' => $input['registration_source'],
            'first_name' => $input['first_name'],
            'last_name' => $input['last_name'],
            'phone' => $input['phone'],
            'email' => $input['email'],
            'birth_date' => (string) ($input['birth_date'] ?? ''),
            'gender' => (string) ($input['gender'] ?? ''),
            'address_line' => (string) ($input['address_line'] ?? ''),
            'terms_accepted' => (bool) ($input['terms_accepted'] ?? false),
            'marketing_opt_in' => (bool) ($input['marketing_opt_in'] ?? false),
            'step' => (int) ($input['step'] ?? 1),
        ]);

        return RespondsWithEnvelope::json(ServiceCode::GuestRegisterDraftSave, $data);
    }

    public function sendRegistrationCode(Request $request): JsonResponse
    {
        $input = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
        ]);

        $otp = $this->domain->call('IdentityService', 'SendRegistrationCode', 'PLATFORM_API', [
            'phone' => $input['phone'],
            'email' => (string) ($input['email'] ?? ''),
        ]);

        $this->deliverOtp($otp, 'platform.registration_code');

        return RespondsWithEnvelope::json(ServiceCode::GuestRegisterSendCode, $this->publicOtp($otp));
    }

    public function verifyRegistrationCode(Request $request): JsonResponse
    {
        $input = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'size:5'],
        ]);

        $session = $this->domain->call('IdentityService', 'VerifyRegistrationCode', 'PLATFORM_API', [
            'identifier' => $input['identifier'],
            'code' => $input['code'],
        ]);

        return $this->sessionResponse(ServiceCode::GuestRegisterVerifyCode, $session, setCookie: true);
    }

    public function selectRegistrationRole(Request $request): JsonResponse
    {
        $input = $request->validate([
            'session_token' => ['sometimes', 'nullable', 'string', 'max:255'],
            'role' => ['required', 'string', 'in:shaliach,business,private_person'],
        ]);

        $token = $this->sessionToken($request, $input['session_token'] ?? null);
        if ($token === '') {
            throw new PermissionDenied;
        }

        $session = $this->domain->call('IdentityService', 'SelectRegistrationRole', 'PLATFORM_API', [
            'session_token' => $token,
            'role' => $input['role'],
        ]);

        return $this->sessionResponse(ServiceCode::GuestRegisterSelectRole, $session, setCookie: true);
    }

    public function sendLoginCode(Request $request): JsonResponse
    {
        $input = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ]);

        $otp = $this->domain->call('IdentityService', 'SendCustomerLoginCode', 'PLATFORM_API', [
            'identifier' => $input['identifier'],
        ]);

        $this->deliverOtp($otp, 'platform.login_code');

        return RespondsWithEnvelope::json(ServiceCode::GuestAuthLoginSendCode, $this->publicOtp($otp));
    }

    public function verifyLoginCode(Request $request): JsonResponse
    {
        $input = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'size:5'],
        ]);

        $session = $this->domain->call('IdentityService', 'VerifyCustomerLoginCode', 'PLATFORM_API', [
            'identifier' => $input['identifier'],
            'code' => $input['code'],
        ]);

        return $this->sessionResponse(ServiceCode::GuestAuthLoginVerifyCode, $session, setCookie: true);
    }

    public function showSession(Request $request): JsonResponse
    {
        $token = $this->sessionToken($request);
        if ($token === '') {
            return RespondsWithEnvelope::json(ServiceCode::GuestAuthSessionShow, [
                'user' => null,
                'expires_at' => null,
                'impersonation' => null,
            ]);
        }

        $session = $this->domain->call('IdentityService', 'GetCustomerSession', 'PLATFORM_API', [
            'session_token' => $token,
        ]);

        return $this->sessionResponse(ServiceCode::GuestAuthSessionShow, $session, setCookie: false);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $this->sessionToken($request);
        if ($token !== '') {
            $this->domain->call('IdentityService', 'LogoutCustomerSession', 'PLATFORM_API', [
                'session_token' => $token,
            ]);
        }

        return RespondsWithEnvelope::json(ServiceCode::GuestAuthLogout, ['ok' => true])
            ->withCookie($this->forgetSessionCookie());
    }

    public function stopImpersonation(Request $request): JsonResponse
    {
        $token = $this->sessionToken($request);
        if ($token === '') {
            throw new PermissionDenied;
        }

        $result = $this->domain->call('IdentityService', 'StopCustomerImpersonation', 'PLATFORM_API', [
            'session_token' => $token,
        ]);

        return RespondsWithEnvelope::json(ServiceCode::GuestAuthImpersonateStop, $result)
            ->withCookie($this->forgetSessionCookie());
    }

    public function suspendImpersonation(Request $request): JsonResponse
    {
        $input = $request->validate([
            'reason_category' => ['required', 'string', 'in:behavior,ads,security,other'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $token = $this->sessionToken($request);
        if ($token === '') {
            throw new PermissionDenied;
        }

        $result = $this->domain->call('IdentityService', 'SuspendImpersonatedUser', 'PLATFORM_API', [
            'session_token' => $token,
            'reason_category' => $input['reason_category'],
            'reason' => $input['reason'],
        ]);

        return RespondsWithEnvelope::json(ServiceCode::GuestAuthImpersonateSuspend, $result)
            ->withCookie($this->forgetSessionCookie());
    }

    /**
     * @param  array<string, mixed>  $otp
     */
    private function deliverOtp(array $otp, string $purpose): void
    {
        $code = (string) ($otp['code'] ?? '');
        if ($code === '') {
            return;
        }

        $channel = (string) ($otp['channel'] ?? 'sms');
        if ($channel === 'email') {
            $email = (string) ($otp['email'] ?? '');
            if ($email === '') {
                return;
            }

            $this->mail->send('platform', 'login-code', $email, [
                'name' => (string) ($otp['first_name'] ?? ''),
                'code' => $code,
                'expires_minutes' => (string) ((int) ($otp['expires_minutes'] ?? 10)),
            ]);

            return;
        }

        $phone = (string) ($otp['phone'] ?? '');
        $body = (string) ($otp['sms_body'] ?? '');
        if ($phone === '' || $body === '') {
            return;
        }

        $this->sms->send($phone, $body, $purpose);
    }

    /**
     * @param  array<string, mixed>  $otp
     * @return array{cooldown_seconds: int, phone: string, email: string, first_name: string, expires_minutes: int, channel: string}
     */
    private function publicOtp(array $otp): array
    {
        return [
            'cooldown_seconds' => (int) ($otp['cooldown_seconds'] ?? 0),
            'phone' => (string) ($otp['phone'] ?? ''),
            'email' => (string) ($otp['email'] ?? ''),
            'first_name' => (string) ($otp['first_name'] ?? ''),
            'expires_minutes' => (int) ($otp['expires_minutes'] ?? 0),
            'channel' => (string) ($otp['channel'] ?? 'sms'),
        ];
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function sessionResponse(ServiceCode $code, array $session, bool $setCookie): JsonResponse
    {
        $token = (string) ($session['session_token'] ?? '');
        $payload = [
            'expires_at' => $session['expires_at'] ?? null,
            'user' => $session['user'] ?? null,
            'impersonation' => $session['impersonation'] ?? null,
        ];

        $response = RespondsWithEnvelope::json($code, $payload);
        if ($setCookie && $token !== '') {
            return $response->withCookie($this->sessionCookie($token));
        }

        return $response;
    }

    private function sessionToken(Request $request, ?string $bodyToken = null): string
    {
        $fromBody = trim((string) ($bodyToken ?? ''));
        if ($fromBody !== '') {
            return $fromBody;
        }

        return trim((string) $request->cookie(self::SessionCookie, ''));
    }

    private function sessionCookie(string $token): Cookie
    {
        return cookie(
            self::SessionCookie,
            $token,
            (int) (self::SessionMaxAge / 60),
            '/',
            null,
            app()->isProduction(),
            true,
            false,
            'Lax',
        );
    }

    private function forgetSessionCookie(): Cookie
    {
        return cookie(
            self::SessionCookie,
            '',
            -1,
            '/',
            null,
            app()->isProduction(),
            true,
            false,
            'Lax',
        );
    }
}
