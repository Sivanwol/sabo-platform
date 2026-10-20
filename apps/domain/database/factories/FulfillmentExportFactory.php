<?php

namespace Database\Factories;

use App\Models\AdvertiserProfile;
use App\Models\FulfillmentExport;
use App\Models\PublishedAd;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FulfillmentExport>
 */
class FulfillmentExportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'published_ad_id' => PublishedAd::factory(),
            'advertiser_profile_id' => AdvertiserProfile::factory(),
            'disk' => config('filesystems.private_disk', config('filesystems.default')),
            'path' => 'fulfillment/test.csv',
            'filename' => 'business-test.csv',
            'recipients' => ['business@example.com', 'system@example.com'],
            'status' => 'generated',
            'mail_payload' => [],
            'download_audit' => [],
            'generated_at' => now(),
        ];
    }
}
