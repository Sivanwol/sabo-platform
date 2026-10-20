<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminLoginAssetsTest extends TestCase
{
    public function test_filament_login_css_hrefs_use_https_when_app_url_is_https(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertSee('https://backoffice.example.test/css/filament/filament/app.css', false);
        $response->assertDontSee('http://backoffice.example.test/css/filament/filament/app.css', false);
    }
}
