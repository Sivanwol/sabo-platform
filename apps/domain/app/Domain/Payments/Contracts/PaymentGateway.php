<?php

namespace App\Domain\Payments\Contracts;

use App\Models\PaymentIntent;

interface PaymentGateway
{
    public function createPaymentLink(PaymentIntent $paymentIntent): PaymentIntent;
}
