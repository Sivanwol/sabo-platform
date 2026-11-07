<?php

namespace Tests\Feature;

use Laravel\Head\Enums\ImageType;
use Laravel\Head\Enums\OgType;
use Laravel\Head\Enums\TwitterCard;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;
use Tests\TestCase;

/**
 * Guards the Head::toArray() shape the Next.js adapter consumes.
 * Fixture lives next to the TypeScript tests so both sides share one dump.
 */
class HeadArrayShapeTest extends TestCase
{
    public function test_to_array_matches_the_shared_fixture(): void
    {
        Head::flush();
        Head::defaults(fn ($head) => $head
            ->title('Sabo', suffix: ' | Sabo')
            ->og(siteName: 'Sabo', type: OgType::Website, locale: 'he_IL')
            ->twitter(card: TwitterCard::SummaryWithLargeImage)
            ->searchableByRobots());

        Head::title('דף הבית')
            ->description('משלוחים חכמים לעסקים ושליחים')
            ->meta('keywords', 'sabo,משלוחים')
            ->canonical('https://sabo.example/he')
            ->og(type: OgType::Website, title: 'דף הבית OG', description: 'תיאור OG')
            ->ogImage('https://cdn.example/og.jpg', alt: 'Sabo', width: 1200, height: 630, type: ImageType::Jpeg)
            ->twitter(card: TwitterCard::SummaryWithLargeImage, site: '@sabo')
            ->schema(Schema::organization()->name('Sabo')->url('https://sabo.example')->logo('https://cdn.example/logo.png')->email('hello@sabo.example')->telephone('+972500000000'))
            ->schema(Schema::webSite()->name('Sabo')->url('https://sabo.example'))
            ->schema(Schema::breadcrumbs()->items([
                'דף הבית' => 'https://sabo.example/',
                'עמוד' => 'https://sabo.example/page',
            ]))
            ->schema(Schema::faq()->questions([
                'מה זה Sabo?' => 'פלטפורמת משלוחים.',
                'זה בחינם?' => 'כן להתחלה.',
            ]));

        $fixture = json_decode(
            (string) file_get_contents(base_path('tests/fixtures/head.fixture.json')),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $this->assertSame($fixture, Head::toArray());
    }
}
