<?php

namespace App\Domain\Gdpr;

use App\Models\AccountDeletionRequest;
use App\Models\User;
use App\Support\OperationalLog;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AccountAnonymizer
{
    public function anonymize(User $user): void
    {
        DB::transaction(function () use ($user): void {
            /** @var array<int, class-string> $erasers */
            $erasers = config('gdpr.erasers', []);

            foreach ($erasers as $class) {
                $eraser = app($class);

                if (! $eraser instanceof AccountDataEraser) {
                    throw new RuntimeException("Configured eraser [{$class}] must implement ".AccountDataEraser::class.'.');
                }

                $eraser->erase($user);
            }

            $user->gdpr_deleted_at = now();
            $user->gdpr_delete = true;
            $user->save();

            AccountDeletionRequest::query()
                ->where('user_id', $user->getKey())
                ->where('status', AccountDeletionRequest::STATUS_PENDING)
                ->latest('requested_at')
                ->first()
                ?->update([
                    'status' => AccountDeletionRequest::STATUS_COMPLETED,
                    'completed_at' => now(),
                    'ip' => null,
                ]);

            // Scrub the requester IP from every deletion-request row for this user so the
            // GDPR erasure leaves no direct network identifiers in the audit trail.
            AccountDeletionRequest::query()
                ->where('user_id', $user->getKey())
                ->whereNotNull('ip')
                ->update(['ip' => null]);
        });

        OperationalLog::info('account_anonymized', [
            'user_id' => (string) $user->getKey(),
        ], $user);
    }
}
