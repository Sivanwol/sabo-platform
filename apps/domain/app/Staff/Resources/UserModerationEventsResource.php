<?php

namespace App\Staff\Resources;

use App\Models\UserModerationEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class UserModerationEventsResource extends StaffResource
{
    protected string $model = UserModerationEvent::class;

    protected bool $readOnly = true;

    protected array $searchable = ['target_email', 'target_phone', 'action', 'reason_category', 'actorUser.email'];

    protected array $sortable = ['id', 'action', 'reason_category', 'created_at'];

    protected array $filterable = ['action', 'reason_category'];

    protected array $visible = [
        'id', 'action', 'target_user_id', 'target_email', 'target_phone', 'target_account_type', 'target_roles',
        'actor_user_id', 'status_from', 'status_to', 'reason_category', 'reason', 'ban_targets', 'metadata', 'created_at',
    ];

    public function query(): Builder
    {
        return UserModerationEvent::query()->with('actorUser:id,email');
    }

    public function present(Model $row): array
    {
        $out = parent::present($row);
        if ($row instanceof UserModerationEvent) {
            $out['actor_email'] = $row->actorUser?->email;
        }

        return $out;
    }
}
