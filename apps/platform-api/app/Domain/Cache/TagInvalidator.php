<?php

namespace App\Domain\Cache;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Sabo\Contracts\Exceptions\ValidationFailed;
use Throwable;

/**
 * Drops allowlisted cache tags and asks Next.js to revalidate them.
 */
final class TagInvalidator
{
    /** @var list<string> */
    public const ALLOWED = ['marketing', 'seo', 'content', 'cities', 'ads'];

    /**
     * @param  list<string>  $tags
     * @return array{removed: int}
     */
    public function invalidate(array $tags): array
    {
        $tags = array_values(array_unique(array_map('strval', $tags)));
        $unknown = array_diff($tags, self::ALLOWED);
        if ($tags === [] || $unknown !== []) {
            throw new ValidationFailed(errors: [['code' => 'tags', 'message' => 'tags must be a non-empty subset of: '.implode(', ', self::ALLOWED), 'field' => 'tags']]);
        }

        $removed = 0;
        try {
            Cache::tags($tags)->flush();
            $removed = count($tags);
        } catch (Throwable) {
            // ponytail: the store has no tag support, so flush everything. Upgrade path: a tagged store (Redis).
            Cache::flush();
        }

        try {
            Http::withHeaders(['x-revalidate-token' => (string) (getenv('REVALIDATE_TOKEN') ?: '')])
                ->timeout(3)
                ->post((string) (getenv('NEXT_REVALIDATE_URL') ?: 'http://platform:3000/api/revalidate'), ['tags' => $tags]);
        } catch (Throwable $e) {
            fwrite(STDERR, 'revalidate failed: '.$e->getMessage()."\n");
        }

        return ['removed' => $removed];
    }

    /**
     * @return array{removed: int}
     */
    public function invalidateMarketing(): array
    {
        return $this->invalidate(['marketing', 'seo']);
    }
}
