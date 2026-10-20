<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Fulfillment\Contracts\LeadExportWriter;
use App\Domain\Fulfillment\Contracts\TransactionalMailer;
use App\Models\ApplicantLead;

class ProcessApplicantLead
{
    public function __construct(
        private ValidateApplicantLead $validator,
        private LeadExportWriter $exportWriter,
        private TransactionalMailer $mailer,
    ) {}

    public function handle(ApplicantLead $lead): ApplicantValidationResult
    {
        $lead->loadMissing('publishedAd');

        $result = $this->validator->handle($lead);

        $wasAccepted = $lead->status === 'accepted';

        $lead->update([
            'match_status' => $result->matchStatus,
            'payment_match_status' => $result->paymentMatchStatus,
            'status' => $result->accepted ? 'accepted' : 'rejected',
            'rejection_reason' => $result->accepted ? null : implode(',', $result->errors),
        ]);

        $ad = $lead->publishedAd;

        if ($result->accepted && ! $wasAccepted && $ad->delivery_count > 0 && $ad->applicantLeads()->where('status', 'accepted')->count() >= $ad->delivery_count) {
            $ad->update([
                'status' => 'fulfilled',
                'fulfilled_at' => now(),
            ]);

            $export = $this->exportWriter->write($ad->refresh());
            $this->mailer->sendFulfillmentExport($export);
        }

        return $result;
    }
}
