<?php

namespace Tests\Feature;

use App\Filament\Auth\StaffLogin;
use App\Grpc\DomainGateway;
use App\Grpc\PlatformApiGateway;
use App\Support\StaffAdminMail;
use Livewire\Livewire;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class StaffLoginMfaTest extends TestCase
{
    /** @var list<array{0: string, 1: string, 2: array<string, mixed>}> */
    public array $calls = [];

    /** @var list<array{0: string, 1: string, 2: array<string, mixed>}> */
    public array $platformCalls = [];

    public bool $mfaRequired = true;

    public bool $codeValid = true;

    public bool $mailAccepted = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app()->setLocale('he');
        $test = $this;

        $client = new class('domain:9001', $test) extends DomainClient
        {
            public function __construct(string $address, private readonly StaffLoginMfaTest $test)
            {
                parent::__construct($address);
            }

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                $this->test->calls[] = [$service, $rpc, $payload];

                return match ($rpc) {
                    'AuthenticateStaff' => [
                        'user_id' => 'staff-1',
                        'name' => 'מנהל',
                        'email' => (string) ($payload['email'] ?? ''),
                        'roles' => ['admin'],
                        'mfa_required' => $this->test->mfaRequired,
                    ],
                    'SendStaffLoginCode' => [
                        'cooldown_seconds' => 30,
                        'email' => 'admin@example.com',
                        'name' => 'מנהל',
                        'code' => '12345678',
                        'expires_minutes' => 10,
                    ],
                    'VerifyStaffLoginCode' => $this->test->codeValid
                        ? [
                            'user_id' => 'staff-1',
                            'name' => 'מנהל',
                            'email' => 'admin@example.com',
                            'roles' => ['admin'],
                            'mfa_required' => false,
                        ]
                        : throw new Forbidden,
                    default => throw new Forbidden,
                };
            }
        };

        $platform = new PlatformApiGateway(transport: function (string $service, string $rpc, array $payload) use ($test): array {
            $test->platformCalls[] = [$service, $rpc, $payload];

            return [
                'accepted' => $test->mailAccepted,
                'provider_message_id' => '',
                'error' => $test->mailAccepted ? '' : 'rejected',
            ];
        });

        $this->app->instance(DomainClient::class, $client);
        $this->app->instance(DomainGateway::class, new DomainGateway(domain: $client));
        $this->app->instance(PlatformApiGateway::class, $platform);
        $this->app->instance(StaffAdminMail::class, new StaffAdminMail($platform));
    }

    public function test_password_step_sends_code_when_mfa_required(): void
    {
        Livewire::test(StaffLogin::class)
            ->fillForm([
                'email' => 'admin@example.com',
                'password' => 'secret',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertSet('awaitingCode', true)
            ->assertSee(__('auth.staff_login_code_label'));

        $rpcs = array_column($this->calls, 1);
        $this->assertContains('AuthenticateStaff', $rpcs);
        $this->assertContains('SendStaffLoginCode', $rpcs);
        $this->assertSame('MailService', $this->platformCalls[0][0] ?? null);
        $this->assertSame('Send', $this->platformCalls[0][1] ?? null);
        $this->assertSame('admin', $this->platformCalls[0][2]['kind'] ?? null);
        $this->assertSame('staff-login', $this->platformCalls[0][2]['template'] ?? null);
        $this->assertGuest();
    }

    public function test_password_step_shows_mail_failure_when_send_rejected(): void
    {
        $this->mailAccepted = false;

        Livewire::test(StaffLogin::class)
            ->fillForm([
                'email' => 'admin@example.com',
                'password' => 'secret',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertNotified(__('auth.staff_mail_failed'));

        $this->assertGuest();
    }

    public function test_valid_code_completes_login(): void
    {
        session([
            'staff_login.pending' => [
                'user_id' => 'staff-1',
                'name' => 'מנהל',
                'email' => 'admin@example.com',
                'roles' => ['admin'],
            ],
            'staff_login.remember' => false,
        ]);

        Livewire::test(StaffLogin::class)
            ->set('awaitingCode', true)
            ->fillForm(['code' => '123456'])
            ->call('submitCode')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertAuthenticated();
        $this->assertSame('staff-1', auth()->id());
    }

    public function test_trusted_device_skips_mfa_challenge(): void
    {
        $this->mfaRequired = false;

        Livewire::test(StaffLogin::class)
            ->fillForm([
                'email' => 'admin@example.com',
                'password' => 'secret',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertSet('awaitingCode', false)
            ->assertRedirect();

        $rpcs = array_column($this->calls, 1);
        $this->assertContains('AuthenticateStaff', $rpcs);
        $this->assertNotContains('SendStaffLoginCode', $rpcs);
        $this->assertAuthenticated();
    }
}
