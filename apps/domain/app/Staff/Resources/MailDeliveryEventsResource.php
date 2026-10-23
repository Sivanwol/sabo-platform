<?php

namespace App\Staff\Resources;

use App\Models\MailDeliveryEvent;

final class MailDeliveryEventsResource extends StaffResource
{
    protected string $model = MailDeliveryEvent::class;

    protected bool $readOnly = true;

    protected array $searchable = ['template_key', 'recipient', 'subject'];

    protected array $sortable = ['id', 'template_key', 'status', 'created_at'];

    protected array $filterable = ['status', 'template_key'];

    protected array $visible = ['id', 'template_key', 'mailer', 'recipient', 'subject', 'status', 'provider_message_id', 'error_message', 'sent_at', 'failed_at', 'created_at'];
}
