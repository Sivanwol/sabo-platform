<?php

namespace App\Domain\DynamicForms\Actions;

use App\Domain\Publishing\Actions\ProcessApplicantLead;
use App\Models\ApplicantLead;
use App\Models\DynamicFormSubmission;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateApplicantLeadFromSubmission
{
    public function __construct(private ProcessApplicantLead $processApplicantLead) {}

    public function handle(DynamicFormSubmission $submission): ?ApplicantLead
    {
        $submission->loadMissing('dynamicForm.publishedAd');

        $form = $submission->dynamicForm;
        $ad = $form?->publishedAd;

        if (! $form || ! $ad || $form->context !== 'applicant') {
            return null;
        }

        $answers = $submission->answers ?? [];
        $lead = DB::transaction(function () use ($ad, $answers, $submission): ApplicantLead {
            $lead = ApplicantLead::query()->create([
                'published_ad_id' => $ad->id,
                'first_name' => Arr::get($answers, 'first_name'),
                'last_name' => Arr::get($answers, 'last_name'),
                'phone' => Arr::get($answers, 'phone'),
                'vehicle_type' => Arr::get($answers, 'vehicle_type'),
                'phone_verified' => false,
                'custom_answers' => $this->customAnswers($answers),
                'status' => 'pending',
            ]);

            $submission->update([
                'applicant_lead_id' => $lead->id,
                'status' => 'processed',
            ]);

            return $lead;
        });

        $this->processApplicantLead->handle($lead);

        return $lead->refresh();
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array<string, mixed>
     */
    private function customAnswers(array $answers): array
    {
        return collect($answers)
            ->except(['first_name', 'last_name', 'phone', 'vehicle_type'])
            ->all();
    }
}
