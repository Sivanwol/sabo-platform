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
    }
}
