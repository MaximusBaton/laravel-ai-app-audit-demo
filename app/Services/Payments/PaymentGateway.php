<?php

namespace App\Services\Payments;

use App\Models\Payment;

interface PaymentGateway
{
    public function createCheckoutSession(Payment $payment, string $description): CheckoutSession;
}
