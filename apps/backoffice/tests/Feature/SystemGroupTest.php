<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\CreditAutomationSettings;
use App\Filament\Pages\Settings\GeneralSettings;
use App\Filament\Pages\Settings\MaintenanceSettings;
use App\Filament\Pages\Settings\PhoneMfaSettings;
use App\Filament\Pages\Settings\SmsTemplateSettings;
use App\Filament\Pages\Settings\SocialLoginSettings;
use App\Filament\Resources\Activities\ActivitiesResource;
use App\Filament\Resources\Activities\Pages\ManageActivities;
use App\Filament\Resources\MailDeliveryEvents\MailDeliveryEventsResource;
use App\Filament\Resources\MailDeliveryEvents\Pages\ManageMailDeliveryEvents;
use App\Filament\Resources\MonthlyCreditOverrides\MonthlyCreditOverridesResource;
use App\Filament\Resources\MonthlyCreditOverrides\Pages\ManageMonthlyCreditOverrides;
use App\Filament\Resources\UserModerationEvents\Pages\ManageUserModerationEvents;
use App\Filament\Resources\UserModerationEvents\UserModerationEventsResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\UsersResource;
use App\Filament\Resources\VehicleDuplicateReports\Pages\ManageVehicleDuplicateReports;
use App\Filament\Resources\VehicleDuplicateReports\VehicleDuplicateReportsResource;
use App\Grpc\DomainGateway;
use App\Grpc\PlatformApiGateway;
use App\Grpc\StaffWriteGateway;
use App\Grpc\SystemWriteGateway;
use App\Models\StaffUser;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class SystemGroupTest extends TestCase
{
    /** @var list<array{string, string, array<string, mixed>, array<string, mixed>|null}> */
    private array $domainCalls = [];

    /** @var list<array<string, mixed>> */
    private array $platformCalls = [];

    private bool $refuse = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app()->setLocale('he');
        $test = $this;
        $client = new class('domain:9001', $test) extends DomainClient
        {
            public function __construct(string $address, private readonly SystemGroupTest $test)
            {
                parent::__construct($address);
            }

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                return $this->test->domainReply($service, $rpc, $payload, $actor instanceof StaffActor ? $actor->toArray() : $actor);
            }
        };

        $domain = new DomainGateway(domain: $client);
        $platform = new PlatformApiGateway(transport: function (string $service, string $rpc, array $payload): array {
            $this->platformCalls[] = [$service, $rpc, $payload];

            return $rpc === 'Send' ? ['accepted' => true, 'provider_message_id' => '', 'error' => ''] : [];
        });
        $this->app->instance(DomainGateway::class, $domain);
        $this->app->instance(PlatformApiGateway::class, $platform);
        $this->app->instance(StaffWriteGateway::class, new StaffWriteGateway($domain, $platform));
        $this->app->instance(SystemWriteGateway::class, new SystemWriteGateway($domain, $platform));

        $this->actAs('admin');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>|null  $actor
     * @return array<string, mixed>
     */
    public function domainReply(string $service, string $rpc, array $payload, ?array $actor): array
    {
        $this->domainCalls[] = [$service, $rpc, json_decode((string) json_encode($payload), true), $actor];

        if ($this->refuse && $service !== 'StaffResourceService') {
            throw new ProviderFailed('Sabo\Contracts\Exceptions\Forbidden: אין הרשאה');
        }

        return match ($service) {
            'StaffResourceService' => $this->resourceReply($rpc, $payload),
            'StaffSystemService' => match ($rpc) {
                'GetSettings' => ['group' => $payload['group'], 'values' => ['enabled' => true, 'contact_email' => 'hello@example.com', 'contact_phone' => '03-1234567', 'contact_whatsapp' => '050-1234567']],
                'UpsertSettings' => ['group' => $payload['group'], 'values' => ['enabled' => false, 'contact_email' => 'new@example.com', 'contact_phone' => '03-7654321', 'contact_whatsapp' => '050-7654321']],
                default => ['id' => (string) $payload['id'], 'status' => 'resolved'],
            },
            'StaffModerationService' => match ($rpc) {
                'CreateUser' => [
                    'id' => 'u-new',
                    'status' => 'pending',
                    'email' => (string) ($payload['email'] ?? ''),
                    'name' => (string) ($payload['name'] ?? ''),
                    'reset_token' => 'token-new',
                ],
                'SendPasswordReset' => [
                    'id' => (string) ($payload['user_id'] ?? ''),
                    'status' => 'active',
                    'email' => 'courier@example.com',
                    'name' => 'שליח',
                    'reset_token' => 'token-reset',
                ],
                default => ['id' => (string) ($payload['user_id'] ?? ''), 'status' => 'suspended'],
            },
            default => ['id' => (string) ($payload['user_id'] ?? ''), 'status' => 'suspended'],
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function resourceReply(string $rpc, array $payload): array
    {
        $rows = match ($payload['resource'] ?? '') {
            'users' => [
                ['id' => 'u-courier', 'name' => 'שליח', 'email' => 'courier@example.com', 'roles' => ['delivery_user'], 'status' => 'active', 'created_at' => '2026-10-01T10:00:00+00:00'],
                ['id' => 'u-suspended', 'name' => 'מושעה', 'email' => 'sus@example.com', 'roles' => ['advertiser_user'], 'status' => 'suspended', 'suspended_at' => '2026-10-02T10:00:00+00:00'],
                ['id' => 'u-operator', 'name' => 'מפעיל', 'email' => 'op@example.com', 'roles' => ['operator'], 'status' => 'active'],
                ['id' => 'u-admin', 'name' => 'מנהל אחר', 'email' => 'admin2@example.com', 'roles' => ['admin'], 'status' => 'active'],
                ['id' => 'user-1', 'name' => 'מנהל', 'email' => 'admin@example.com', 'roles' => ['admin'], 'status' => 'active'],
                ['id' => 'u-super', 'name' => 'על', 'email' => 'super@example.com', 'roles' => ['super_admin'], 'status' => 'active'],
            ],
            'user_moderation_events' => [['id' => '1', 'action' => 'suspended', 'target_email' => 'courier@example.com', 'actor_email' => 'admin@example.com', 'status_from' => 'active', 'status_to' => 'suspended', 'reason_category' => 'behavior', 'created_at' => '2026-10-02T10:00:00+00:00']],
            'activities' => [['id' => '1', 'log_name' => 'default', 'description' => 'staff.settings.saved', 'subject_type' => null, 'event' => null, 'created_at' => '2026-10-02T10:00:00+00:00']],
            'mail_delivery_events' => [['id' => '1', 'template_key' => 'auth.password_reset', 'recipient' => 'courier@example.com', 'status' => 'failed', 'error_message' => 'x', 'created_at' => '2026-10-02T10:00:00+00:00']],
            'vehicle_duplicate_reports' => [
                ['id' => '1', 'vehicle_identifier' => '12-345-67', 'attempting_email' => 'a@example.com', 'existing_email' => 'b@example.com', 'context' => 'profile', 'status' => 'open', 'created_at' => '2026-10-02T10:00:00+00:00'],
                ['id' => '2', 'vehicle_identifier' => '76-543-21', 'status' => 'resolved', 'created_at' => '2026-10-02T10:00:00+00:00'],
            ],
            'monthly_credit_overrides' => [['id' => '5', 'user_id' => 'u-courier', 'user_email' => 'courier@example.com', 'is_excluded' => true, 'credits' => 40, 'reason' => 'בדיקה', 'created_at' => '2026-10-02T10:00:00+00:00']],
            default => [],
        };

        return match ($rpc) {
            'List' => ['data' => $rows, 'total' => count($rows), 'per_page' => 25, 'current_page' => 1, 'last_page' => 1],
            'Delete' => ['deleted' => true],
            default => ['data' => ['id' => '5', ...(array) ($payload['data'] ?? [])]],
        };
    }

    private function actAs(string $role): void
    {
        $this->actingAs(new StaffUser(id: 'user-1', name: 'צוות', email: 'staff@example.com', roles: [$role]));
    }

    /**
     * Writes only: reads are not counted.
     *
     * @return list<string>
     */
    private function rpcs(): array
    {
        return array_map(fn (array $call): string => $call[0].'.'.$call[1], array_values(array_filter($this->domainCalls, fn (array $call): bool => ! in_array($call[1], ['List', 'Get', 'GetSettings'], true))));
    }

    public function test_every_screen_is_registered_in_the_hebrew_system_group(): void
    {
        foreach ([
            UsersResource::class => ManageUsers::class,
            UserModerationEventsResource::class => ManageUserModerationEvents::class,
            ActivitiesResource::class => ManageActivities::class,
            MailDeliveryEventsResource::class => ManageMailDeliveryEvents::class,
            VehicleDuplicateReportsResource::class => ManageVehicleDuplicateReports::class,
            MonthlyCreditOverridesResource::class => ManageMonthlyCreditOverrides::class,
        ] as $resource => $page) {
            $this->assertSame(['index'], array_keys($resource::getPages()), $resource);
            $this->assertSame('מערכת', $resource::getNavigationGroup(), $resource);
            $this->assertNotSame('', $resource::getNavigationLabel());
            $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', $resource::getNavigationLabel(), $resource);
            $this->assertNoRawKeys(Livewire::test($page)->assertOk());
        }

        foreach ([GeneralSettings::class, CreditAutomationSettings::class, MaintenanceSettings::class, SocialLoginSettings::class, PhoneMfaSettings::class, SmsTemplateSettings::class] as $page) {
            $this->assertSame('מערכת', $page::getNavigationGroup(), $page);
            $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', $page::getNavigationLabel(), $page);
            $this->assertTrue($page::canAccess());
            $this->assertNoRawKeys(Livewire::test($page)->assertOk());
        }
    }

    private function assertNoRawKeys(Testable $component): void
    {
        foreach (['fields', 'states', 'pages', 'resources', 'actions', 'messages', 'navigation', 'helpers', 'values'] as $group) {
            $component->assertDontSee("admin.{$group}.");
        }
    }

    public function test_users_list_shows_domain_rows_and_admin_moderates_a_lower_role(): void
    {
        Livewire::test(ManageUsers::class)
            ->assertCanSeeTableRecords(['u-courier', 'u-super'])
            ->assertTableActionVisible('suspend_user', 'u-courier')
            ->assertTableActionVisible('ban_user', 'u-courier')
            ->assertTableActionVisible('send_password_reset', 'u-courier')
            ->assertTableActionVisible('edit', 'u-courier')
            ->assertTableActionHidden('release_user', 'u-courier')
            ->assertTableActionVisible('release_user', 'u-suspended')
            ->assertTableActionHidden('suspend_user', 'u-suspended')
            ->callTableAction('suspend_user', 'u-courier', ['reason_category' => 'behavior', 'reason' => 'ספאם', 'suspended_until' => null])
            ->callTableAction('ban_user', 'u-courier', ['ban_targets' => 'both', 'reason_category' => 'security', 'reason' => 'הונאה'])
            ->callTableAction('release_user', 'u-suspended', ['reason' => ''])
            ->callTableAction('send_password_reset', 'u-courier');

        $this->assertSame(
            ['StaffModerationService.Suspend', 'StaffModerationService.Ban', 'StaffModerationService.Release', 'StaffModerationService.SendPasswordReset'],
            $this->rpcs(),
        );
        $suspend = collect($this->domainCalls)->firstWhere(1, 'Suspend');
        $this->assertSame(['user_id' => 'u-courier', 'reason_category' => 'behavior', 'reason' => 'ספאם', 'suspended_until' => ''], $suspend[2]);
        $this->assertSame(['user_id' => 'user-1', 'roles' => ['admin']], $suspend[3]);
        $mail = collect($this->platformCalls)->firstWhere(1, 'Send');
        $this->assertSame('MailService', $mail[0] ?? null);
        $this->assertSame('password-reset', $mail[2]['template'] ?? null);
        $this->assertSame('courier@example.com', $mail[2]['to'] ?? null);
    }

    public function test_admin_creates_a_user_through_create_user_rpc(): void
    {
        Livewire::test(ManageUsers::class)
            ->assertActionVisible('create')
            ->callAction('create', [
                'name' => 'שליח חדש',
                'email' => 'new@example.com',
                'role' => 'delivery_user',
            ]);

        $this->assertSame(['StaffModerationService.CreateUser'], $this->rpcs());
        $create = collect($this->domainCalls)->firstWhere(1, 'CreateUser');
        $this->assertSame([
            'name' => 'שליח חדש',
            'email' => 'new@example.com',
            'role' => 'delivery_user',
        ], $create[2]);
        $mail = collect($this->platformCalls)->firstWhere(1, 'Send');
        $this->assertSame('password-reset', $mail[2]['template'] ?? null);
        $this->assertSame('new@example.com', $mail[2]['to'] ?? null);
    }

    public function test_operator_cannot_create_users_and_can_export_moderation_csv(): void
    {
        $this->actAs('operator');

        Livewire::test(ManageUsers::class)->assertActionHidden('create');
        Livewire::test(ManageUserModerationEvents::class)
            ->assertActionVisible('export_csv')
            ->assertSee(__('admin.actions.download_csv'));

        $response = $this->get(route('admin.user-moderation-events.export'));
        $response->assertOk();
        $response->assertHeader('content-disposition');
        $this->assertStringContainsString('created_at', $response->streamedContent());
        $this->assertStringContainsString('courier@example.com', $response->streamedContent());
        $this->assertContains('StaffResourceService.List', array_map(
            fn (array $call): string => $call[0].'.'.$call[1],
            $this->domainCalls,
        ));
    }

    public function test_edit_saves_the_profile_then_changes_the_role_only_when_it_changed(): void
    {
        Livewire::test(ManageUsers::class)
            ->callTableAction('edit', 'u-courier', ['first_name' => 'דנה', 'last_name' => 'לוי', 'phone' => '0501234567', 'role' => 'advertiser_user'])
            ->callTableAction('edit', 'u-courier', ['first_name' => 'דנה', 'last_name' => 'לוי', 'phone' => '', 'role' => 'delivery_user']);

        $this->assertSame(['StaffResourceService.Save', 'StaffModerationService.SetRole', 'StaffResourceService.Save'], $this->rpcs());
        $save = collect($this->domainCalls)->firstWhere(1, 'Save');
        $this->assertSame(['resource' => 'users', 'id' => 'u-courier', 'data' => ['first_name' => 'דנה', 'last_name' => 'לוי', 'name' => 'דנה לוי', 'phone' => '0501234567']], $save[2]);
        $this->assertSame('advertiser_user', collect($this->domainCalls)->firstWhere(1, 'SetRole')[2]['role']);
    }

    public function test_hierarchy_hides_every_action_on_self_peers_and_super_admins(): void
    {
        $page = Livewire::test(ManageUsers::class);

        // Admin: not self, not another admin, not a super admin.
        foreach (['user-1', 'u-admin', 'u-super'] as $target) {
            foreach (['edit', 'send_password_reset', 'suspend_user', 'ban_user'] as $action) {
                $page->assertTableActionHidden($action, $target);
            }
        }
        $page->assertTableActionVisible('suspend_user', 'u-operator');

        // Super admin: lower roles only, never self or another super admin.
        $this->actingAs(new StaffUser(id: 'u-super', name: 'על', email: 'super@example.com', roles: ['super_admin']));
        $page = Livewire::test(ManageUsers::class);
        foreach (['u-super'] as $target) {
            foreach (['edit', 'send_password_reset', 'suspend_user', 'ban_user'] as $action) {
                $page->assertTableActionHidden($action, $target);
            }
        }
        $page->assertTableActionVisible('suspend_user', 'u-admin')->assertTableActionVisible('ban_user', 'user-1');
    }

    public function test_operator_is_read_only_everywhere(): void
    {
        $this->actAs('operator');

        $page = Livewire::test(ManageUsers::class)->assertCanSeeTableRecords(['u-courier']);
        foreach (['edit', 'send_password_reset', 'suspend_user', 'ban_user'] as $action) {
            $page->assertTableActionHidden($action, 'u-courier');
        }
        $page->assertTableActionHidden('release_user', 'u-suspended');

        Livewire::test(ManageVehicleDuplicateReports::class)->assertTableActionHidden('resolve', '1');

        Livewire::test(ManageMonthlyCreditOverrides::class)
            ->assertCanSeeTableRecords(['5'])
            ->assertTableActionHidden('edit', '5')
            ->assertTableActionHidden('delete', '5')
            ->assertActionHidden('create');
        $this->assertFalse(MonthlyCreditOverridesResource::canCreate());

        foreach ([GeneralSettings::class, CreditAutomationSettings::class, MaintenanceSettings::class, SocialLoginSettings::class, PhoneMfaSettings::class, SmsTemplateSettings::class] as $settings) {
            $component = Livewire::test($settings)->assertOk();
            $this->assertFalse($component->instance()->canSave(), $settings);
            $component->assertDontSee('שמירה');
            $component->call('save')->assertForbidden();
        }

        $this->assertSame([], $this->rpcs());
    }

    public function test_read_only_logs_list_without_any_write_controls(): void
    {
        $this->actAs('operator');

        Livewire::test(ManageUserModerationEvents::class)
            ->assertCanSeeTableRecords(['1'])
            ->assertSee('השהיה')
            ->assertActionVisible('export_csv');
        Livewire::test(ManageActivities::class)->assertCanSeeTableRecords(['1'])->assertActionHidden('create');
        Livewire::test(ManageMailDeliveryEvents::class)->assertCanSeeTableRecords(['1'])->assertSee('נכשל')->assertActionHidden('create');

        foreach ([UserModerationEventsResource::class, ActivitiesResource::class, MailDeliveryEventsResource::class, VehicleDuplicateReportsResource::class] as $resource) {
            $this->assertFalse($resource::canCreate(), $resource);
            $this->assertFalse($resource::canEdit(null), $resource);
            $this->assertFalse($resource::canDelete(null), $resource);
        }
    }

    public function test_admin_resolves_only_open_duplicate_reports(): void
    {
        Livewire::test(ManageVehicleDuplicateReports::class)
            ->assertTableActionVisible('resolve', '1')
            ->assertTableActionHidden('resolve', '2')
            ->callTableAction('resolve', '1');

        $this->assertSame(['StaffSystemService.ResolveVehicleDuplicate'], $this->rpcs());
    }

    public function test_admin_manages_monthly_credit_overrides_through_the_resource_registry(): void
    {
        Livewire::test(ManageMonthlyCreditOverrides::class)
            ->assertTableActionVisible('edit', '5')
            ->callTableAction('edit', '5', ['is_excluded' => false, 'credits' => 90, 'reason' => 'עודכן', 'starts_at' => null, 'ends_at' => null])
            ->callTableAction('delete', '5');

        $this->assertSame(['StaffResourceService.Save', 'StaffResourceService.Delete'], $this->rpcs());
        $save = collect($this->domainCalls)->firstWhere(1, 'Save');
        $this->assertSame('monthly_credit_overrides', $save[2]['resource']);
        $this->assertSame('5', $save[2]['id']);
        $this->assertSame(90, $save[2]['data']['credits']);
    }

    public function test_admin_saves_settings_and_general_purges_caches(): void
    {
        Livewire::test(MaintenanceSettings::class)
            ->assertSet('data.enabled', true)
            ->assertSee('שמירה')
            ->fillForm(['enabled' => false])
            ->call('save')
            ->assertSet('data.enabled', false);

        Livewire::test(GeneralSettings::class)->assertSet('data.contact_email', 'hello@example.com')->call('save');

        $saves = array_values(array_filter($this->domainCalls, fn (array $call): bool => $call[1] === 'UpsertSettings'));
        $this->assertSame(['maintenance', 'general'], array_column(array_column($saves, 2), 'group'));
        $this->assertSame([['CacheService', 'InvalidateTags', ['tags' => ['seo', 'marketing', 'content']]]], $this->platformCalls);
    }

    public function test_domain_refusal_becomes_a_hebrew_notification_not_a_crash(): void
    {
        $page = Livewire::test(ManageUsers::class)->assertCanSeeTableRecords(['u-courier']);
        $settings = Livewire::test(MaintenanceSettings::class);
        $this->refuse = true;

        $page->callTableAction('suspend_user', 'u-courier', ['reason_category' => 'behavior', 'reason' => 'ספאם'])
            ->assertNotified('אין הרשאה לבצע את הפעולה.');

        $settings->call('save')->assertNotified('אין הרשאה לבצע את הפעולה.');
    }
}
