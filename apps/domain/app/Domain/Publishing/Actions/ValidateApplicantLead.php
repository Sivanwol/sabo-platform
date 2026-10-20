<?php

namespace App\Domain\Publishing\Actions;

use App\Enums\VehicleType;
use App\Models\ApplicantLead;
use App\Models\PublishedAd;
use Illuminate\Support\Arr;

class ValidateApplicantLead
{
    public function handle(ApplicantLead $lead): ApplicantValidationResult
    {
        $lead->loadMissing([
            'publishedAd.advertiserProfile.user',
        ]);

        $errors = [];
        $ad = $lead->publishedAd;

        foreach (['first_name', 'last_name', 'phone', 'vehicle_type'] as $field) {
            if (blank($lead->{$field})) {
                $errors[] = "missing_{$field}";
            }
        }

        if (filled($lead->vehicle_type) && VehicleType::tryFrom((string) $lead->vehicle_type) === null) {
            $errors[] = 'vehicle_invalid';
        }

        if ($ad->advertiserProfile?->user?->status !== 'active') {
            $errors[] = 'business_not_active';
        }

        if (! in_array($ad->status, ['active', 'approved'], true)) {
            $errors[] = 'ad_not_active';
        }

        if ($ad->delivery_count > 0 && $ad->applicantLeads()->where('status', 'accepted')->count() >= $ad->delivery_count) {
            $errors[] = 'quota_reached';
        }

        $vehicleMatches = $this->vehicleMatches($lead, $ad);
        if (! $vehicleMatches) {
            $errors[] = 'vehicle_mismatch';
        }

        $customQuestionsComplete = $this->customQuestionsComplete($lead, $ad);
        if (! $customQuestionsComplete) {
            $errors[] = 'custom_answers_missing';
        }

        $paymentMatches = ! $ad->payment_required || in_array($ad->payment_status, ['paid', 'not_required'], true);
        if (! $paymentMatches) {
            $errors[] = 'payment_not_ready';
        }

        return new ApplicantValidationResult(
            accepted: $errors === [],
            matchStatus: $vehicleMatches ? 'matched' : 'rejected',
            paymentMatchStatus: $paymentMatches ? 'matched' : 'rejected',
            errors: $errors,
        );
    }

    private function vehicleMatches(ApplicantLead $lead, PublishedAd $ad): bool
    {
        if (VehicleType::tryFrom((string) $lead->vehicle_type) === null) {
            return false;
        }

        $allowed = $ad->allowed_vehicle_types;

        if (blank($allowed)) {
            $allowed = [];
        }

        return blank($allowed) || in_array($lead->vehicle_type, $allowed, true);
    }

    private function customQuestionsComplete(ApplicantLead $lead, PublishedAd $ad): bool
    {
        $questions = collect($ad->custom_applicant_questions ?? [])->take(3);
        $answers = $lead->custom_answers ?? [];

        return $questions
            ->filter(fn (array $question): bool => (bool) ($question['required'] ?? true))
            ->every(fn (array $question): bool => filled(Arr::get($answers, $question['key'] ?? '')));
    }
}
