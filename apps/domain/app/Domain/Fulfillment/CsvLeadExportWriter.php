<?php

namespace App\Domain\Fulfillment;

use App\Domain\Fulfillment\Contracts\LeadExportWriter;
use App\Models\FulfillmentExport;
use App\Models\PublishedAd;
use Illuminate\Support\Str;

class CsvLeadExportWriter implements LeadExportWriter
{
    public function write(PublishedAd $publishedAd): FulfillmentExport
    {
        $publishedAd->loadMissing(['advertiserProfile.user', 'applicantLeads']);

        $filename = sprintf(
            'advertiser-%s-%s-ad-%s.csv',
            $publishedAd->advertiser_profile_id,
            Str::of((string) $publishedAd->advertiserProfile?->user?->email)
                ->replaceMatches('/[^A-Za-z0-9@._-]+/', '-')
                ->trim('-')
                ->toString(),
            $publishedAd->public_number,
        );

        // Domain never touches the bucket. platform-api stores the bytes and
        // returns a stored file id; only the id is kept here.
        $fileId = app(FileStorageGateway::class)->store(
            path: 'fulfillment/'.$filename,
            contents: $this->buildCsv($publishedAd),
            originalName: $filename,
            mime: 'text/csv',
        );

        return FulfillmentExport::query()->updateOrCreate(
            ['published_ad_id' => $publishedAd->id, 'filename' => $filename],
            [
                'advertiser_profile_id' => $publishedAd->advertiser_profile_id,
                'disk' => 'files',
                'path' => $fileId,
                'recipients' => array_values(array_filter([
                    $publishedAd->advertiserProfile?->user?->email,
                    config('services.system_export_email'),
                ])),
                'status' => 'generated',
                'generated_at' => now(),
            ],
        );
    }

    private function buildCsv(PublishedAd $publishedAd): string
    {
        $questions = collect($publishedAd->custom_applicant_questions ?? [])->take(3);
        $headers = ['First name', 'Last name', 'Phone', 'Vehicle type'];

        foreach ($questions as $question) {
            $headers[] = (string) ($question['label'] ?? $question['key']);
        }

        $rows = [$headers];

        foreach ($publishedAd->applicantLeads()->where('status', 'accepted')->get() as $lead) {
            $row = [$lead->first_name, $lead->last_name, $lead->phone, $lead->vehicle_type];

            foreach ($questions as $question) {
                $row[] = (string) data_get($lead->custom_answers, $question['key'] ?? '', '');
            }

            $rows[] = $row;
        }

        return collect($rows)
            ->map(fn (array $row): string => collect($row)->map(fn (string $cell): string => '"'.str_replace('"', '""', $cell).'"')->implode(','))
            ->implode("\n")."\n";
    }
}
