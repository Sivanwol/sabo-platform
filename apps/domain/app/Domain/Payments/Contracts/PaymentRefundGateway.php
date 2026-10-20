<?php

namespace App\Domain\Payments\Contracts;

use App\Models\RefundRequest;

interface PaymentRefundGateway
{
    public function refund(RefundRequest $refundRequest): RefundRequest;

    public function cancel(RefundRequest $refundRequest): RefundRequest;
}
