<?php

namespace App\Http\Controllers;

use App\Grpc\DomainGateway;
use App\Models\StaffUser;
use App\Support\DomainRecords;
use Illuminate\Http\Request;
use Sabo\Contracts\Staff\StaffRoleHierarchy;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV of the moderation log. Rows come from StaffResourceService List, never Eloquent.
 */
final class UserModerationEventExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless(
            $user instanceof StaffUser && (new StaffRoleHierarchy)->canViewStaffContext($user->roles),
            403,
        );

        $filename = 'user-moderation-events-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'created_at',
                'action',
                'target_email',
                'target_phone',
                'actor_email',
                'status_from',
                'status_to',
                'reason_category',
                'reason',
                'ban_targets',
            ]);

            $page = 1;
            $gateway = app(DomainGateway::class);
            do {
                $paginator = DomainRecords::paginate(
                    $gateway,
                    'user_moderation_events',
                    $page,
                    200,
                    sortColumn: 'created_at',
                    sortDirection: 'desc',
                );
                foreach ($paginator->items() as $record) {
                    $ban = $record->ban_targets ?? [];
                    fputcsv($handle, [
                        $record->created_at,
                        $record->action,
                        $this->csvSafe(is_string($record->target_email ?? null) ? $record->target_email : null),
                        $this->csvSafe(is_string($record->target_phone ?? null) ? $record->target_phone : null),
                        $this->csvSafe(is_string($record->actor_email ?? null) ? $record->actor_email : null),
                        $record->status_from,
                        $record->status_to,
                        $record->reason_category,
                        $this->csvSafe(is_string($record->reason ?? null) ? $record->reason : null),
                        is_array($ban) ? implode('|', $ban) : (string) $ban,
                    ]);
                }
                $page++;
            } while ($paginator->hasMorePages());

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function csvSafe(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return str_starts_with($value, '=') || str_starts_with($value, '+') || str_starts_with($value, '-') || str_starts_with($value, '@')
            ? "'{$value}"
            : $value;
    }
}
