<?php

namespace App\Staff\Resources;

use App\Models\RefundRequest;
use App\Support\CurrentStaffActor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

final class RefundRequestsResource extends StaffResource
{
    protected string $model = RefundRequest::class;

    protected array $searchable = ['reason'];

    protected array $sortable = ['id', 'amount_minor', 'status', 'type', 'processed_at', 'created_at'];

    protected array $filterable = ['status', 'type', 'payment_order_id', 'payment_intent_id'];

    protected array $visible = ['id', 'payment_order_id', 'payment_intent_id', 'requested_by_user_id', 'type', 'amount_minor', 'currency', 'reason', 'status', 'processed_at', 'created_at'];

    protected array $writable = ['payment_order_id', 'payment_intent_id', 'type', 'amount_minor', 'currency', 'reason', 'status'];

    public function prepare(array $data, ?Model $row): array
    {
        if ($row === null) {
            $data['requested_by_user_id'] = CurrentStaffActor::get()?->userId;
        }
        if (($data['status'] ?? null) === 'processed' && $row?->processed_at === null) {
            $data['processed_at'] = now();
        }

        return $data;
    }

    public function rules(?Model $row): array
    {
        return [
            'payment_order_id' => ['nullable', 'integer', 'exists:payment_orders,id'],
            'payment_intent_id' => ['nullable', 'integer', 'exists:payment_intents,id'],
            'type' => ['required', Rule::in(['cancel', 'refund'])],
            'amount_minor' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['pending', 'processed', 'failed'])],
        ];
    }
}
