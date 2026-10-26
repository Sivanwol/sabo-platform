<?php

namespace Tests\Feature;

use App\Domain\Cache\TagInvalidator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Sabo\Contracts\Generated\RpcCatalog;
use Tests\TestCase;

class InvalidateTagsTest extends TestCase
{
    public function test_allowlisted_tags_are_flushed_and_revalidated(): void
    {
        Http::fake();
        Cache::tags(['cities'])->put('k', 'v', 60);
        Cache::tags(['ads'])->put('other', 'v', 60);

        $result = (new TagInvalidator)->invalidate(['cities']);

        $this->assertSame(['removed' => 1], $result);
        $this->assertNull(Cache::tags(['cities'])->get('k'));
        $this->assertSame('v', Cache::tags(['ads'])->get('other'));
        Http::assertSent(fn ($request): bool => $request['tags'] === ['cities']);
    }

    public function test_marketing_delegates_with_marketing_and_seo_tags(): void
    {
        Http::fake();

        (new TagInvalidator)->invalidateMarketing();

        Http::assertSent(fn ($request): bool => $request['tags'] === ['marketing', 'seo']);
    }

    public function test_unknown_or_empty_tags_are_rejected(): void
    {
        Http::fake();

        foreach ([['users'], ['marketing', 'users'], []] as $tags) {
            try {
                (new TagInvalidator)->invalidate($tags);
                $this->fail('expected ValidationFailed');
            } catch (ValidationFailed) {
                // expected
            }
        }
        Http::assertNothingSent();
    }

    public function test_rpc_is_in_the_catalog_with_code_5007(): void
    {
        $row = collect(RpcCatalog::all())->firstWhere('rpc', 'InvalidateTags');

        $this->assertSame(5007, $row['code']);
        $this->assertSame(['BACKOFFICE'], $row['callers']);
    }
}
