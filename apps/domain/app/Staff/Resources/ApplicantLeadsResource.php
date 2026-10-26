<?php

namespace App\Staff\Resources;

use App\Models\ApplicantLead;

final class ApplicantLeadsResource extends ReadOnlyStaffResource
{
    protected string $model = ApplicantLead::class;

    protected array $searchable = ['first_name', 'last_name', 'phone'];

    protected array $sortable = ['first_name', 'last_name', 'status', 'created_at'];

    protected array $filterable = ['status', 'match_status', 'payment_match_status', 'published_ad_id'];

    protected array $visible = [
        'id', 'published_ad_id', 'first_name', 'last_name', 'phone', 'vehicle_type', 'phone_verified',
        'match_status', 'payment_match_status', 'status', 'rejection_reason', 'created_at',
    ];
}
