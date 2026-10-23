<?php

namespace Tests\Feature;

use App\Filament\Resources\CreditCouponRecipients\CreditCouponRecipientsResource;
use App\Filament\Resources\CreditCouponRecipients\Pages\ManageCreditCouponRecipients;
use App\Filament\Resources\CreditCoupons\CreditCouponsResource;
use App\Filament\Resources\CreditLedgerEntries\CreditLedgerEntriesResource;
use App\Filament\Resources\CreditPackages\CreditPackagesResource;
use App\Filament\Resources\CreditPackages\Pages\ManageCreditPackages;
use App\Filament\Resources\CreditWallets\CreditWalletsResource;
use App\Filament\Resources\CreditWallets\Pages\ManageCreditWallets;
use App\Filament\Resources\DynamicForms\DynamicFormsResource;
use App\Filament\Resources\DynamicForms\Pages\ManageDynamicForms;
use App\Filament\Resources\DynamicFormSubmissions\DynamicFormSubmissionsResource;
use App\Filament\Resources\DynamicFormSubmissions\Pages\ManageDynamicFormSubmissions;
use App\Filament\Resources\PaymentIntents\Pages\ManagePaymentIntents;
use App\Filament\Resources\PaymentIntents\PaymentIntentsResource;
use App\Filament\Resources\PaymentOrders\PaymentOrdersResource;
use App\Filament\Resources\RefundRequests\RefundRequestsResource;
use App\Grpc\DomainGateway;
use App\Grpc\PlatformApiGateway;
use App\Grpc\StaffWriteGateway;
use App\Models\StaffUser;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Sabo\Contracts\DomainClient;
use Sabo\Contracts\Exceptions\ProviderFailed;
use Sabo\Contracts\Staff\StaffActor;
use Tests\TestCase;

class PaymentsFormsTest extends TestCase
{
    /** @var list<array{string, string, array<string, mixed>, array<string, mixed>|StaffActor|null}> */
    private array $calls = [];

    private bool $fail = false;

    /** @var array<string, array<string, mixed>> */
    private array $rows;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app()->setLocale('he');
        $this->rows = [
            'credit_packages' => ['id' => '3', 'name' => 'סטרטר', 'credits' => 50, 'amount_minor' => 4900, 'currency' => 'ILS', 'is_active' => true, 'sort_order' => 0],
            'credit_coupons' => ['id' => '4', 'code' => 'SABO10', 'name' => 'עשר', 'credits' => 10, 'is_active' => true, 'redemptions_count' => 2, 'recipients_count' => 1],
            'credit_coupon_recipients' => ['id' => '5', 'credit_coupon_id' => 4, 'coupon_code' => 'SABO10', 'email' => 'a@example.com', 'phone' => null, 'credits' => null],
            'credit_wallets' => ['id' => '6', 'advertiser_name' => 'פיצה בע״מ', 'advertiser_email' => 'pizza@example.com', 'balance_credits' => 120],
            'credit_ledger_entries' => ['id' => '7', 'advertiser_name' => 'פיצה בע״מ', 'type' => 'admin_adjustment', 'credits_delta' => 5, 'balance_after' => 125, 'coupon_code' => null, 'description' => 'תיקון'],
            'payment_orders' => ['id' => '8', 'provider' => 'cardcom', 'transaction_id' => 'tx-1', 'amount_minor' => 4900, 'currency' => 'ILS', 'status' => 'paid'],
            'payment_intents' => ['id' => '9', 'local_reference' => 'ad-123', 'amount_minor' => 4900, 'currency' => 'ILS', 'status' => 'pending', 'has_payment_link' => true],
            'refund_requests' => ['id' => '10', 'type' => 'refund', 'amount_minor' => 500, 'currency' => 'ILS', 'status' => 'pending'],
            'dynamic_forms' => ['id' => '11', 'name' => 'ליד', 'slug' => 'lead', 'context' => 'external', 'status' => 'active', 'schema' => [['name' => 'email', 'type' => 'text']]],
            'dynamic_form_submissions' => ['id' => '12', 'form_name' => 'ליד', 'status' => 'submitted', 'answers' => ['email' => 'x@example.com'], 'meta' => []],
        ];

        $test = $this;
        $client = new class('domain:9001', $test) extends DomainClient
        {
            public function __construct(string $address, private readonly PaymentsFormsTest $test)
            {
                parent::__construct($address);
            }

            public function call(string $service, string $rpc, string $caller, array $payload, array|StaffActor|null $actor = null): array
            {
                return $this->test->reply($service, $rpc, $payload, $actor);
            }
        };
        $domain = new DomainGateway(domain: $client);
        $this->app->instance(DomainGateway::class, $domain);
        $this->app->instance(StaffWriteGateway::class, new StaffWriteGateway($domain, new PlatformApiGateway(transport: fn (): array => [])));

        $this->actingAs(new StaffUser(id: 'user-1', name: 'מנהל', email: 'admin@example.com', roles: ['admin']));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function reply(string $service, string $rpc, array $payload, array|StaffActor|null $actor): array
    {
        $this->calls[] = [$service, $rpc, $payload, $actor];
        if ($this->fail && $rpc !== 'List') {
            throw new ProviderFailed('Sabo\Contracts\Exceptions\ValidationFailed: אין מספיק קרדיטים בארנק');
        }

        return match ($service.'.'.$rpc) {
            'StaffResourceService.List' => ['data' => [$this->rows[$payload['resource']]], 'total' => 1, 'per_page' => 25, 'current_page' => 1, 'last_page' => 1],
            'StaffResourceService.Save' => ['data' => ['id' => '99', ...(array) $payload['data']]],
            'StaffResourceService.Delete' => ['deleted' => true],
            'StaffPaymentsService.ImportCouponRecipients' => ['created' => 2, 'updated' => 1, 'failed' => 3],
            'StaffPaymentsService.OpenPaymentLink' => ['url' => 'https://pay.example/x'],
            default => [],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function payloads(string $service, string $rpc): array
    {
        return array_values(array_map(fn (array $call): array => json_decode((string) json_encode($call[2]), true), array_filter($this->calls, fn (array $call): bool => $call[0] === $service && $call[1] === $rpc)));
    }

    public function test_every_screen_is_hebrew_and_in_the_payments_or_forms_group(): void
    {
        $payments = [CreditPackagesResource::class, CreditCouponsResource::class, CreditCouponRecipientsResource::class, CreditWalletsResource::class, CreditLedgerEntriesResource::class, PaymentOrdersResource::class, PaymentIntentsResource::class, RefundRequestsResource::class];
        foreach ($payments as $resource) {
            $this->assertSame('תשלומים', $resource::getNavigationGroup(), $resource);
        }
        foreach ([DynamicFormsResource::class, DynamicFormSubmissionsResource::class] as $resource) {
            $this->assertSame('טפסים', $resource::getNavigationGroup(), $resource);
        }
        $this->assertSame('חבילות קרדיט', CreditPackagesResource::getNavigationLabel());
        $this->assertSame('שליחות טפסים', DynamicFormSubmissionsResource::getNavigationLabel());
    }

    public function test_lists_render_domain_rows_with_the_actor_on_the_wire(): void
    {
        Livewire::test(ManageCreditPackages::class)->assertCanSeeTableRecords(['3'])->assertSee('סטרטר');
        Livewire::test(ManageCreditWallets::class)->assertSee('פיצה בע״מ')->assertSee('120');
        Livewire::test(ManageDynamicFormSubmissions::class)->assertSee('ליד');

        $this->assertSame(['credit_packages', 'credit_wallets', 'dynamic_form_submissions'], array_column(array_column($this->calls, 2), 'resource'));
        $this->assertSame(['user_id' => 'user-1', 'roles' => ['admin']], $this->calls[0][3]);
    }

    public function test_create_edit_and_delete_package_go_through_staff_resource_service(): void
    {
        Livewire::test(ManageCreditPackages::class)
            ->callAction(CreateAction::class, ['name' => 'חדש', 'credits' => 20, 'amount_minor' => 1900, 'currency' => 'ILS', 'is_active' => true, 'sort_order' => 1])
            ->assertHasNoFormErrors()
            ->callAction(TestAction::make(EditAction::class)->table('3'), ['credits' => 75])
            ->callAction(TestAction::make(DeleteAction::class)->table('3'));

        $saves = $this->payloads('StaffResourceService', 'Save');
        $this->assertSame('credit_packages', $saves[0]['resource']);
        $this->assertSame('', $saves[0]['id']);
        $this->assertSame(20, $saves[0]['data']['credits']);
        $this->assertSame('3', $saves[1]['id']);
        $this->assertSame(75, $saves[1]['data']['credits']);
        $this->assertSame(['resource' => 'credit_packages', 'id' => '3'], $this->payloads('StaffResourceService', 'Delete')[0]);
    }

    public function test_domain_failure_becomes_a_hebrew_toast(): void
    {
        $this->fail = true;

        Livewire::test(ManageCreditPackages::class)
            ->callAction(CreateAction::class, ['name' => 'חדש', 'credits' => 20, 'currency' => 'ILS', 'sort_order' => 0])
            ->assertNotified('אין מספיק קרדיטים בארנק');
    }

    public function test_operators_can_read_but_not_write(): void
    {
        $this->actingAs(new StaffUser(id: 'user-2', name: 'מפעיל', email: 'op@example.com', roles: ['operator']));

        $this->assertFalse(CreditPackagesResource::canCreate());
        $this->assertFalse(CreditPackagesResource::canEdit(null));
        Livewire::test(ManageCreditPackages::class)
            ->assertSee('סטרטר')
            ->assertActionHidden(CreateAction::class)
            ->assertActionHidden(TestAction::make(EditAction::class)->table('3'));
    }

    public function test_read_only_screens_never_offer_writes(): void
    {
        foreach ([CreditWalletsResource::class, CreditLedgerEntriesResource::class, PaymentOrdersResource::class, PaymentIntentsResource::class, DynamicFormSubmissionsResource::class] as $resource) {
            $this->assertFalse($resource::canCreate(), $resource);
        }
    }

    public function test_wallet_adjust_calls_the_adjust_credits_rpc(): void
    {
        Livewire::test(ManageCreditWallets::class)
            ->callAction(TestAction::make('adjust_credits')->table('6'), ['type' => 'admin_refund', 'credits_delta' => -15, 'description' => 'החזר'])
            ->assertNotified(__('admin.messages.adjust_credits_saved'));

        $this->assertSame([['wallet_id' => '6', 'type' => 'admin_refund', 'credits_delta' => -15, 'description' => 'החזר']], $this->payloads('StaffPaymentsService', 'AdjustCredits'));
    }

    public function test_wallet_adjust_surfaces_domain_rejection_and_rejects_zero(): void
    {
        $this->fail = true;
        Livewire::test(ManageCreditWallets::class)
            ->callAction(TestAction::make('adjust_credits')->table('6'), ['type' => 'admin_adjustment', 'credits_delta' => -999, 'description' => 'x'])
            ->assertNotified('אין מספיק קרדיטים בארנק');

        Livewire::test(ManageCreditWallets::class)
            ->callAction(TestAction::make('adjust_credits')->table('6'), ['type' => 'admin_adjustment', 'credits_delta' => 0, 'description' => 'x'])
            ->assertHasActionErrors(['credits_delta']);
    }

    public function test_recipients_download_template_and_import_csv(): void
    {
        $csv = "email,phone,credits\na@example.com,,5\n";

        Livewire::test(ManageCreditCouponRecipients::class)
            ->callAction('download_template')
            ->assertFileDownloaded('credit-coupon-recipients-template.csv', "email,phone,credits\ncustomer@example.com,,50\n,0501234567,\n")
            ->callAction('import_csv', ['credit_coupon_id' => '4', 'csv' => UploadedFile::fake()->createWithContent('r.csv', $csv)])
            ->assertNotified(__('admin.messages.credit_coupon_recipient_import_finished'));

        $this->assertSame([['coupon_id' => '4', 'csv' => $csv]], $this->payloads('StaffPaymentsService', 'ImportCouponRecipients'));
    }

    public function test_payment_intent_open_link_asks_the_domain_for_the_url(): void
    {
        Livewire::test(ManagePaymentIntents::class)
            ->assertSee('ad-123')
            ->callAction(TestAction::make('open_payment_link')->table('9'))
            ->assertNotified();

        $this->assertSame([['payment_intent_id' => '9']], $this->payloads('StaffPaymentsService', 'OpenPaymentLink'));
    }

    public function test_dynamic_form_schema_is_sent_as_json_and_validated(): void
    {
        $schema = '[{"name":"phone","type":"text"}]';

        Livewire::test(ManageDynamicForms::class)
            ->callAction(CreateAction::class, ['name' => 'חדש', 'slug' => 'new', 'context' => 'external', 'status' => 'active', 'schema' => $schema])
            ->assertHasNoFormErrors();
        Livewire::test(ManageDynamicForms::class)
            ->callAction(CreateAction::class, ['name' => 'חדש', 'slug' => 'new', 'context' => 'external', 'status' => 'active', 'schema' => '{broken'])
            ->assertHasActionErrors(['schema']);

        $saves = $this->payloads('StaffResourceService', 'Save');
        $this->assertCount(1, $saves);
        $this->assertSame([['name' => 'phone', 'type' => 'text']], $saves[0]['data']['schema']);
    }

    public function test_submission_view_shows_answers(): void
    {
        Livewire::test(ManageDynamicFormSubmissions::class)
            ->mountAction(TestAction::make('view')->table('12'))
            ->assertActionDataSet(fn (array $data): bool => $data['form_name'] === 'ליד' && str_contains($data['answers'], 'x@example.com'));
    }
}
