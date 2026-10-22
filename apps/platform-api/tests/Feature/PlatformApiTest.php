<?php

namespace Tests\Feature;

use App\Console\DomainCommands;
use App\Mail\MailRenderer;
use App\Support\RejectDomainDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Sabo\Contracts\Generated\RpcCatalog;
use Sabo\Contracts\ServiceCode;
use Tests\TestCase;

class PlatformApiTest extends TestCase
{
    public function test_every_api_route_has_a_unique_service_code(): void
    {
        $codes = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/')) {
                continue;
            }
            $code = $route->defaults['service'] ?? null;
            $this->assertNotNull($code, $route->uri());
            $this->assertNotContains($code, $codes);
            $codes[] = $code;
            $this->assertNotNull(ServiceCode::tryFrom((int) $code));
        }
        $this->assertNotEmpty($codes);
        $this->assertFileDoesNotExist(database_path('migrations/0001_01_01_000000_create_users_table.php'));
    }

    public function test_web_index_is_gone(): void
    {
        $this->get('/')->assertNotFound();
    }

    public function test_no_welcome_blade_view(): void
    {
        $this->assertFileDoesNotExist(resource_path('views/welcome.blade.php'));
        $this->assertFileDoesNotExist(base_path('vite.config.js'));
    }

    public function test_clockwork_web_ui_is_off(): void
    {
        $this->assertFalse(config('clockwork.web'));
        $this->assertFalse(config('clockwork.enable'));
        $this->assertSame('files', config('clockwork.storage'));
        $this->get('/clockwork')->assertNotFound();
    }

    public function test_esek_route_rejects_a_shaliach_token(): void
    {
        $this->getJson('/api/esek/ads', ['X-Guard' => 'shaliach'])->assertUnauthorized();
    }

    public function test_mail_renderer_escapes_and_rejects_unknown_tags(): void
    {
        $renderer = new MailRenderer;
        $html = $renderer->render('<p>{{ name }}</p>', ['name' => '<b>Ada</b>'], ['name']);
        $this->assertStringContainsString('&lt;b&gt;Ada&lt;/b&gt;', $html);

        $this->expectException(ValidationFailed::class);
        $renderer->render('<p>{{ name }} {{ extra }}</p>', ['name' => 'Ada'], ['name']);
    }

    public function test_scheduler_calls_domain_command_rpcs(): void
    {
        $rpcs = array_column(RpcCatalog::all(), 'rpc');
        foreach (DomainCommands::schedule() as $rpc) {
            $this->assertContains($rpc, $rpcs);
        }
    }

    public function test_domain_database_url_is_rejected(): void
    {
        RejectDomainDatabase::check(null, null);
        RejectDomainDatabase::check('', '');
        $this->expectException(RuntimeException::class);
        RejectDomainDatabase::check('postgres://domain', null);
    }

    public function test_shaliach_token_is_rejected_on_staff_routes(): void
    {
        $this->postJson('/api/staff/cache/invalidate', [], ['X-Guard' => 'shaliach'])->assertUnauthorized();
    }
}
