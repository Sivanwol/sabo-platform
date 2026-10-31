<?php

namespace Tests\Feature;

use App\Sms\SmsProvider;
use Illuminate\Support\Facades\Mail;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\ServiceCode;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    /** @var list<array{service: string, rpc: string, payload: array<string, mixed>}> */
    public array $calls = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->calls = [];
        $test = $this;

        $this->app->instance(DomainClient::class, new class($test) extends DomainClient
        {
            public function __construct(private AuthApiTest $test)
            {
                parent::__construct('fake:1');
            }

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                $this->test->calls[] = compact('service', 'rpc', 'payload');

                return match ($rpc) {
                    'SaveRegistrationDraft' => [
                        'user_id' => 'u1',
                        'onboarding_expires_at' => '2026-11-07T00:00:00+02:00',
                    ],
                    'SendRegistrationCode', 'SendCustomerLoginCode' => [
                        'cooldown_seconds' => 0,
                        'phone' => (string) ($payload['phone'] ?? '0501234567'),
                        'email' => (string) ($payload['email'] ?? 'a@example.com'),
                        'first_name' => 'Ada',
                        'code' => '12345',
                        'sms_body' => 'קוד 12345',
                        'expires_minutes' => 10,
                        'channel' => 'sms',
                    ],
                    'VerifyRegistrationCode', 'VerifyCustomerLoginCode' => [
                        'session_token' => 'sess-token',
                        'expires_at' => '2026-11-07T00:00:00+02:00',
                        'user' => ['id' => 'u1', 'first_name' => 'Ada', 'user_type' => ''],
                        'impersonation' => null,
                    ],
                    'GetCustomerSession' => [
                        'session_token' => '',
                        'expires_at' => '2026-11-07T00:00:00+02:00',
                        'user' => ['id' => 'u1', 'first_name' => 'Ada'],
                        'impersonation' => null,
                    ],
                    'LogoutCustomerSession', 'RecordSmsDelivery', 'StopCustomerImpersonation' => [],
                    'SuspendImpersonatedUser' => ['status' => 'suspended', 'return_url' => 'https://backoffice.test'],
                    'SelectRegistrationRole' => [
                        'session_token' => 'sess-token',
                        'expires_at' => '2026-11-07T00:00:00+02:00',
                        'user' => ['id' => 'u1', 'user_type' => 'shaliach'],
                        'impersonation' => null,
                    ],
                    default => [],
                };
            }
        });

        $this->app->instance(SmsProvider::class, new class implements SmsProvider
        {
            public function send(string $phone, string $body, string $purpose): array
            {
                return [
                    'provider' => 'mailpit',
                    'provider_message_id' => 'm1',
                    'status' => 'mirrored',
                ];
            }
        });
    }

    public function test_register_draft_calls_domain(): void
    {
        $response = $this->postJson('/api/auth/register/draft', [
            'registration_source' => 'shaliach',
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'phone' => '0501234567',
            'email' => 'ada@example.com',
            'step' => 1,
        ], ['X-Guard' => 'guest']);

        $response->assertOk()
            ->assertJsonPath('service', ServiceCode::GuestRegisterDraftSave->value)
            ->assertJsonPath('data.user_id', 'u1');
        $this->assertSame('SaveRegistrationDraft', $this->calls[0]['rpc']);
    }

    public function test_register_send_code_delivers_sms_and_hides_code(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/auth/register/send-code', [
            'phone' => '0501234567',
            'email' => 'ada@example.com',
        ], ['X-Guard' => 'guest']);

        $response->assertOk()
            ->assertJsonPath('service', ServiceCode::GuestRegisterSendCode->value)
            ->assertJsonMissingPath('data.code')
            ->assertJsonPath('data.channel', 'sms');

        $rpcs = array_column($this->calls, 'rpc');
        $this->assertContains('SendRegistrationCode', $rpcs);
        $this->assertContains('RecordSmsDelivery', $rpcs);
    }

    public function test_verify_sets_sabo_session_cookie(): void
    {
        $response = $this->postJson('/api/auth/register/verify-code', [
            'identifier' => '0501234567',
            'code' => '12345',
        ], ['X-Guard' => 'guest']);

        $response->assertOk()
            ->assertJsonPath('data.user.id', 'u1')
            ->assertPlainCookie('sabo_session', 'sess-token');
    }

    public function test_session_without_cookie_returns_null_user(): void
    {
        $this->getJson('/api/auth/session', ['X-Guard' => 'guest'])
            ->assertOk()
            ->assertJsonPath('data.user', null);
    }
}
