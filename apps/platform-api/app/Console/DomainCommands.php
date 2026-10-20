<?php

namespace App\Console;

/**
 * Scheduler entries. Each one calls a domain command RPC and does not touch the database.
 */
final class DomainCommands
{
    /**
     * @return array<string, string>
     */
    public static function schedule(): array
    {
        return [
            'ads:expire' => 'ExpireDueAds',
            'ads:publish-scheduled' => 'PublishScheduledAds',
            'ads:close-applicant-windows' => 'CloseApplicantWindows',
            'credits:expire-lots' => 'ExpireCreditLots',
            'credits:grant-monthly' => 'GrantMonthlyCredits',
            'account:process-deletions' => 'ProcessAccountDeletions',
        ];
    }
}
