<?php

namespace Tests\Feature;

use App\Grpc\GrpcWorker;
use App\Models\AdvertiserProfile;
use App\Models\CreditCoupon;
use App\Models\CreditCouponRecipient;
use App\Models\CreditLedgerEntry;
use App\Models\CreditPackage;
use App\Models\CreditWallet;
use App\Models\DynamicForm;
use App\Models\PaymentIntent;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Sabo\Contracts\Exceptions\Forbidden;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StaffPaymentsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', ['--force' => true]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function tearDown(): void
    {
        Schema::dropAllTables();

        parent::tearDown();
    }

    public function test_package_crud_validates_and_operator_cannot_write(): void
    {
        $admin = $this->staff('admin');

        $saved = $this->resource('Save', ['resource' => 'credit_packages', 'data' => ['name' => 'Starter', 'credits' => 50, 'amount_minor' => 4900, 'currency' => 'ILS', 'is_active' => true]], $admin, 'admin');
        $this->assertSame(50, $saved['data']['credits']);

        $this->resource('Save', ['resource' => 'credit_packages', 'id' => $saved['data']['id'], 'data' => ['credits' => 75]], $admin, 'admin');
        $this->assertSame(75, CreditPackage::query()->firstOrFail()->credits);

        try {
            $this->resource('Save', ['resource' => 'credit_packages', 'data' => ['name' => 'Bad', 'credits' => 0, 'currency' => 'ILS']], $admin, 'admin');
            $this->fail('credits 0 must fail');
        } catch (ValidationFailed $e) {
            $this->assertSame('credits', $e->errors[0]['field']);
        }

        $this->expectException(Forbidden::class);
        $this->resource('Delete', ['resource' => 'credit_packages', 'id' => $saved['data']['id']], $this->staff('operator'), 'operator');
    }

    public function test_coupon_code_is_normalized_or_generated(): void
    {
        $admin = $this->staff('admin');

        $typed = $this->resource('Save', ['resource' => 'credit_coupons', 'data' => ['code' => 'sabo 10!', 'name' => 'Ten', 'credits' => 10, 'max_redemptions_per_advertiser' => 1]], $admin, 'admin');
        $this->assertSame('SABO10', $typed['data']['code']);

        $generated = $this->resource('Save', ['resource' => 'credit_coupons', 'data' => ['code' => '', 'name' => 'Auto', 'credits' => 5, 'max_redemptions_per_advertiser' => 1]], $admin, 'admin');
        $this->assertStringStartsWith('CREDIT-', $generated['data']['code']);

        $this->expectException(ValidationFailed::class);
        $this->resource('Save', ['resource' => 'credit_coupons', 'data' => ['code' => 'SABO10', 'name' => 'Dup', 'credits' => 5, 'max_redemptions_per_advertiser' => 1]], $admin, 'admin');
    }

    public function test_read_only_resources_list_but_reject_writes(): void
    {
        $admin = $this->staff('admin');
        $wallet = $this->wallet();
        PaymentIntent::factory()->create(['advertiser_profile_id' => $wallet->advertiser_profile_id, 'published_ad_id' => null, 'payment_url' => 'https://pay.example/x']);

        $wallets = $this->resource('List', ['resource' => 'credit_wallets'], $admin, 'admin');
        $this->assertSame($wallet->advertiserProfile->display_name, $wallets['data'][0]['advertiser_name']);

        $intents = $this->resource('List', ['resource' => 'payment_intents'], $admin, 'admin');
        $this->assertTrue($intents['data'][0]['has_payment_link']);
        $this->assertArrayNotHasKey('payment_url', $intents['data'][0]);

        $this->expectException(Forbidden::class);
        $this->resource('Save', ['resource' => 'credit_wallets', 'id' => (string) $wallet->id, 'data' => ['balance_credits' => 999]], $admin, 'admin');
    }

    public function test_dynamic_form_and_refund_request_save(): void
    {
        $admin = $this->staff('admin');

        $form = $this->resource('Save', ['resource' => 'dynamic_forms', 'data' => ['name' => 'Lead', 'slug' => 'lead', 'context' => 'external', 'schema' => [['name' => 'email', 'type' => 'text']], 'status' => 'active']], $admin, 'admin');
        $this->assertSame('email', $form['data']['schema'][0]['name']);
        $this->assertSame(1, DynamicForm::query()->count());

        $refund = $this->resource('Save', ['resource' => 'refund_requests', 'data' => ['type' => 'refund', 'amount_minor' => 500, 'currency' => 'ILS', 'status' => 'pending']], $admin, 'admin');
        $this->assertSame((string) $admin->id, $refund['data']['requested_by_user_id']);

        $done = $this->resource('Save', ['resource' => 'refund_requests', 'id' => $refund['data']['id'], 'data' => ['status' => 'processed']], $admin, 'admin');
        $this->assertNotNull($done['data']['processed_at']);
    }

    public function test_adjust_credits_goes_through_the_wallet_service(): void
    {
        $admin = $this->staff('admin');
        $wallet = $this->wallet();

        $grant = $this->payments('AdjustCredits', ['wallet_id' => (string) $wallet->id, 'type' => 'admin_adjustment', 'credits_delta' => 40, 'description' => 'פיצוי'], $admin, 'admin');
        $this->assertSame(40, $grant['wallet']['balance_credits']);
        $this->assertSame(40, $grant['entry']['balance_after']);
        $this->assertDatabaseHas('activity_log', ['description' => 'staff.credits.adjusted', 'causer_id' => $admin->id]);
        $this->assertSame((string) $admin->id, (string) data_get(CreditLedgerEntry::query()->firstOrFail()->metadata, 'actor_id'));

        $take = $this->payments('AdjustCredits', ['wallet_id' => (string) $wallet->id, 'type' => 'admin_refund', 'credits_delta' => -15, 'description' => 'תיקון'], $admin, 'admin');
        $this->assertSame(25, $take['wallet']['balance_credits']);

        foreach ([['credits_delta' => -100], ['credits_delta' => 0], ['credits_delta' => 5, 'type' => 'purchase']] as $bad) {
            try {
                $this->payments('AdjustCredits', ['wallet_id' => (string) $wallet->id, 'type' => 'admin_adjustment', 'description' => 'x', ...$bad], $admin, 'admin');
                $this->fail('must reject '.json_encode($bad));
            } catch (ValidationFailed) {
                $this->assertSame(25, CreditWallet::query()->firstOrFail()->balance_credits);
            }
        }

        $this->expectException(Forbidden::class);
        $this->payments('AdjustCredits', ['wallet_id' => (string) $wallet->id, 'type' => 'admin_adjustment', 'credits_delta' => 1, 'description' => 'x'], $this->staff('operator'), 'operator');
    }

    public function test_csv_import_creates_updates_and_counts_failures(): void
    {
        $admin = $this->staff('admin');
        $coupon = CreditCoupon::factory()->create();
        $csv = "\xEF\xBB\xBFemail,phone,credits\nA@Example.com,,50\n,050-123 4567,\nnot-an-email,,\n,,\n,0501234567,7\nx@example.com,,0\n";

        $result = $this->payments('ImportCouponRecipients', ['coupon_id' => (string) $coupon->id, 'csv' => $csv], $admin, 'admin');

        $this->assertSame(['created' => 2, 'updated' => 1, 'failed' => 3], $result);
        $this->assertSame(2, CreditCouponRecipient::query()->count());
        $this->assertSame(7, CreditCouponRecipient::query()->where('normalized_phone', '0501234567')->value('credits'));
        $this->assertDatabaseHas('credit_coupon_recipients', ['normalized_email' => 'a@example.com', 'credits' => 50]);
    }

    public function test_open_payment_link_returns_url_and_audits(): void
    {
        $operator = $this->staff('operator');
        $with = PaymentIntent::factory()->create(['published_ad_id' => null, 'payment_url' => 'https://pay.example/x']);
        $without = PaymentIntent::factory()->create(['published_ad_id' => null, 'payment_url' => null]);

        $this->assertSame('https://pay.example/x', $this->payments('OpenPaymentLink', ['payment_intent_id' => (string) $with->id], $operator, 'operator')['url']);
        $this->assertDatabaseHas('activity_log', ['description' => 'staff.payment_link.opened', 'causer_id' => $operator->id]);

        $this->expectException(ValidationFailed::class);
        $this->payments('OpenPaymentLink', ['payment_intent_id' => (string) $without->id], $operator, 'operator');
    }

    private function wallet(): CreditWallet
    {
        return CreditWallet::query()->create(['advertiser_profile_id' => AdvertiserProfile::factory()->create()->id])->load('advertiserProfile');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function resource(string $rpc, array $payload, User $actor, string $role): array
    {
        return (new GrpcWorker)->handle('StaffResourceService', $rpc, 'BACKOFFICE', $payload, ['user_id' => (string) $actor->id, 'roles' => [$role]]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function payments(string $rpc, array $payload, User $actor, string $role): array
    {
        return (new GrpcWorker)->handle('StaffPaymentsService', $rpc, 'BACKOFFICE', $payload, ['user_id' => (string) $actor->id, 'roles' => [$role]]);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        Role::findOrCreate($role, 'web');
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }
}
