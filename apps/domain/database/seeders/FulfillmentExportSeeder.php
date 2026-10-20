<?php

namespace Database\Seeders;

use App\Models\AdvertiserProfile;
use App\Models\FulfillmentExport;
use App\Models\PublishedAd;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FulfillmentExportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $advertiserProfile = AdvertiserProfile::query()->first() ?? AdvertiserProfile::factory()->create();
        $publishedAd = PublishedAd::query()->first() ?? PublishedAd::factory()->create([
            'advertiser_profile_id' => $advertiserProfile->id,
            'category_id' => $advertiserProfile->category_id,
            'city_id' => $advertiserProfile->city_id,
        ]);
        $demoEmailDomain = $this->demoEmailDomain();

        FulfillmentExport::factory()
            ->count(10)
            ->state(fn (): array => [
                'published_ad_id' => $publishedAd->id,
                'advertiser_profile_id' => $advertiserProfile->id,
                'path' => 'fulfillment/seeded/'.Str::uuid().'.csv',
                'filename' => fake()->slug(3).'-leads.csv',
                'recipients' => [
                    "business@{$demoEmailDomain}",
                    "operations@{$demoEmailDomain}",
                ],
                'mail_payload' => [
                    'template_key' => 'fulfillment.export_ready',
                    'subject' => 'Fulfillment export ready',
                    'context' => [
                        'ad' => [
                            'public_number' => $publishedAd->public_number,
                        ],
                        'business' => [
                            'name' => fake()->company(),
                        ],
                    ],
                ],
            ])
            ->create();
    }

    private function demoEmailDomain(): string
    {
        $override = trim((string) env('SEED_EMAIL_DOMAIN', ''));

        if ($override !== '' && filter_var($override, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return $override;
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($host) || $host === '' || in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1'], true)) {
            return 'example.com';
        }

        return $host;
    }
}
