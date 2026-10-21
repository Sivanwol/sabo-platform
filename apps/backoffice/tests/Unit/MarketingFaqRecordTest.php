<?php

namespace Tests\Unit;

use App\Models\MarketingFaqRecord;
use App\Models\MarketingRecommendationRecord;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\TestCase;

class MarketingFaqRecordTest extends TestCase
{
    public function test_from_row_returns_eloquent_model_keyed_for_filament_actions(): void
    {
        $record = MarketingFaqRecord::fromRow([
            'id' => 'faq-1',
            'placement' => 'home',
            'question' => 'שאלה?',
            'answer' => 'תשובה',
            'is_published' => true,
            'sort_order' => 2,
            'image_file_id' => null,
        ]);

        $this->assertInstanceOf(Model::class, $record);
        $this->assertSame('faq-1', $record->getKey());
        $this->assertSame('שאלה?', $record->question);

        $keyed = collect([['id' => 'faq-1', 'placement' => 'home', 'question' => 'Q', 'answer' => 'A', 'is_published' => false, 'sort_order' => 0]])
            ->mapWithKeys(fn (array $row): array => [
                (string) $row['id'] => MarketingFaqRecord::fromRow($row),
            ])
            ->all();

        $this->assertInstanceOf(MarketingFaqRecord::class, $keyed['faq-1']);
    }

    public function test_recommendation_from_row_returns_eloquent_model(): void
    {
        $record = MarketingRecommendationRecord::fromRow([
            'id' => 'rec-1',
            'name' => 'n',
            'title' => 't',
            'body' => 'b',
            'is_published' => true,
        ]);

        $this->assertInstanceOf(Model::class, $record);
        $this->assertSame('rec-1', $record->getKey());
    }
}
