<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Support\Str;

/**
 * Local replacement for Stripe Checkout, used when PAYMENTS_DRIVER=fake.
 */
class FakePaymentGateway implements PaymentGateway
{
    public function createCheckoutSession(Payment $payment, string $description): CheckoutSession
    {
        $id = 'fake_cs_'.Str::random(24);

        return new CheckoutSession($id, route('fake-checkout.show', $id));
    }
}
