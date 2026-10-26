<?php

namespace Tests\Unit;

use App\Domain\Content\ContentBlockValidator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContentBlockValidatorTest extends TestCase
{
    private ContentBlockValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ContentBlockValidator;
    }

    #[Test]
    public function it_keeps_column_slot_blocks_on_sanitize(): void
    {
        $input = [
            'root' => ['props' => []],
            'content' => [
                [
                    'type' => 'Columns',
                    'props' => [
                        'id' => 'cols-1',
                        'columns' => '2',
                        'left' => [
                            ['type' => 'Title', 'props' => ['id' => 't1', 'text' => 'ימין', 'level' => 'h2']],
                        ],
                        'center' => [],
                        'right' => [
                            ['type' => 'RichText', 'props' => ['id' => 'r1', 'html' => '<p>שמאל</p>']],
                        ],
                    ],
                ],
            ],
            'zones' => [],
        ];

        $clean = $this->validator->sanitizeContent($input);

        $this->assertSame([], $this->validator->errors($clean));
        $this->assertSame('Columns', $clean['content'][0]['type']);
        $this->assertSame('ימין', $clean['content'][0]['props']['left'][0]['props']['text']);
        $this->assertSame('<p>שמאל</p>', $clean['content'][0]['props']['right'][0]['props']['html']);
    }

    #[Test]
    public function it_sanitizes_table_cells_and_accepts_the_block(): void
    {
        $input = [
            'root' => ['props' => []],
            'content' => [
                [
                    'type' => 'Table',
                    'props' => [
                        'id' => 'tbl-1',
                        'headers' => [['text' => 'A'], ['text' => 'B']],
                        'rows' => [
                            ['cells' => [['text' => '1'], ['text' => '2']]],
                        ],
                    ],
                ],
            ],
            'zones' => [],
        ];

        $clean = $this->validator->sanitizeContent($input);

        $this->assertSame([], $this->validator->errors($clean));
        $this->assertSame('A', $clean['content'][0]['props']['headers'][0]['text']);
        $this->assertSame('2', $clean['content'][0]['props']['rows'][0]['cells'][1]['text']);
    }

    #[Test]
    public function it_counts_nested_slot_blocks_toward_the_max(): void
    {
        $nested = [];
        for ($i = 0; $i < ContentBlockValidator::MAX_BLOCKS; $i++) {
            $nested[] = ['type' => 'Title', 'props' => ['id' => "t{$i}", 'text' => "n{$i}", 'level' => 'h2']];
        }

        $content = [
            'root' => ['props' => []],
            'content' => [
                [
                    'type' => 'Columns',
                    'props' => [
                        'id' => 'cols-max',
                        'columns' => '2',
                        'left' => $nested,
                        'center' => [],
                        'right' => [],
                    ],
                ],
            ],
            'zones' => [],
        ];

        // Columns itself + MAX nested titles.
        $this->assertNotEmpty($this->validator->errors($content));
    }
}
