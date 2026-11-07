<?php

namespace Tests\Feature;

use App\Grpc\GrpcWorker;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CatalogRpcTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('seo_pages');
        Schema::dropIfExists('cities');
        Schema::create('seo_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('keywords', 500)->nullable();
            $table->string('canonical', 500)->nullable();
            $table->string('robots', 100)->nullable();
            $table->string('og_title', 160)->nullable();
            $table->string('og_description', 320)->nullable();
            $table->string('og_image', 500)->nullable();
            $table->string('twitter_card', 50)->nullable();
            $table->string('og_type', 40)->nullable();
            $table->string('og_image_alt', 200)->nullable();
            $table->string('schema_type', 40)->nullable();
            $table->json('faq')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function test_list_cities_returns_database_rows(): void
    {
        DB::table('cities')->insert([
            'name' => 'Haifa',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = (new GrpcWorker)->handle('CatalogService', 'ListCities', 'PLATFORM_API', []);

        $this->assertSame('Haifa', $result['items'][0]['name']);
    }

    public function test_seo_get_reads_the_seo_pages_table(): void
    {
        DB::table('seo_pages')->insert([
            'key' => 'home',
            'title' => 'Sabo',
            'description' => 'לוח',
            'keywords' => 'שילוח',
            'canonical' => 'https://example.com/',
            'robots' => 'index,follow',
            'og_title' => 'Sabo OG',
            'og_description' => 'OG desc',
            'og_image' => 'https://example.com/og.png',
            'twitter_card' => 'summary_large_image',
            'og_type' => 'website',
            'og_image_alt' => 'Sabo',
            'schema_type' => 'WebPage',
            'faq' => json_encode([]),
            'version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = (new GrpcWorker)->handle(
            'SeoService',
            'GetPage',
            'BACKOFFICE',
            ['key' => 'home'],
            ['user_id' => 'staff-1', 'roles' => ['admin']],
        );

        $this->assertSame('Sabo', $result['title']);
        $this->assertSame('שילוח', $result['keywords']);
        $this->assertSame('https://example.com/', $result['canonical']);
        $this->assertSame('Sabo OG', $result['og_title']);
        $this->assertSame('summary_large_image', $result['twitter_card']);
        $this->assertSame('website', $result['og_type']);
        $this->assertSame('WebPage', $result['schema_type']);
        $this->assertArrayHasKey('site', $result);
        $this->assertNotSame('', (string) ($result['site']['site_name'] ?? ''));
    }
}
