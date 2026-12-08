<?php

namespace App\Http\Controllers;

use App\Jobs\SendFakeStripeWebhook;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Local stand-in for the Stripe-hosted checkout page (PAYMENTS_DRIVER=fake).
 */
class FakeCheckoutController extends Controller
{
    public function show(string $session): View
    {
        $payment = Payment::with('job', 'company')->where('stripe_session_id', $session)->firstOrFail();

        return view('fake-checkout.show', ['payment' => $payment, 'session' => $session]);
    }

    public function pay(string $session): RedirectResponse
    {
        $payment = Payment::where('stripe_session_id', $session)->firstOrFail();

        SendFakeStripeWebhook::dispatch($payment->id);

        return redirect()->to(route('billing.success').'?session_id='.$session);
    }

    public function cancel(): RedirectResponse
    {
        return redirect()->route('billing.cancel');
    }
}
