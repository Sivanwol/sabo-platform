<?php

namespace Tests\Unit;

use App\Support\ContentRevisionDiff;
use PHPUnit\Framework\TestCase;

class ContentRevisionDiffTest extends TestCase
{
    public function test_marks_added_removed_changed_and_same_blocks_and_seo_changes(): void
    {
        $title = ['type' => 'Title', 'props' => ['text' => 'א']];
        $left = ['seo' => ['title' => 'א', 'noindex' => false], 'content' => ['content' => [$title, ['type' => 'Cta', 'props' => []], ['type' => 'Image', 'props' => []]]]];
        $right = ['seo' => ['title' => 'ב', 'noindex' => false], 'content' => ['content' => [$title, ['type' => 'Cta', 'props' => ['label' => 'x']]]]];

        $diff = ContentRevisionDiff::compare($left, $right);

        $this->assertSame([['field' => 'title', 'left' => 'א', 'right' => 'ב']], $diff['seo']);
        $this->assertSame(['same', 'changed', 'removed'], array_column($diff['blocks'], 'status'));
        $this->assertSame('added', ContentRevisionDiff::compare([], $left)['blocks'][0]['status']);
    }
}
