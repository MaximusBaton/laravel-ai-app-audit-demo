<?php

namespace App\Jobs;

use App\Models\Payment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Plays the part of Stripe for the fake payments driver: sends a signed
 * checkout.session.completed event to the app's webhook endpoint.
 */
class SendFakeStripeWebhook implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $paymentId) {}

    public function handle(): void
    {
        $payment = Payment::findOrFail($this->paymentId);

        $payload = (string) json_encode([
            'id' => 'evt_fake_'.Str::random(24),
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'created' => time(),
            'livemode' => false,
            'data' => [
                'object' => [
                    'id' => $payment->stripe_session_id,
                    'object' => 'checkout.session',
                    'amount_total' => $payment->amount,
                    'currency' => $payment->currency,
                    'payment_status' => 'paid',
                    'status' => 'complete',
                    'client_reference_id' => (string) $payment->id,
                    'metadata' => ['payment_id' => (string) $payment->id],
                ],
            ],
        ]);

        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, (string) config('services.stripe.webhook_secret'));

        Http::withBody($payload, 'application/json')
            ->withHeaders(['Stripe-Signature' => "t={$timestamp},v1={$signature}"])
            ->post((string) config('payments.fake_webhook_url'))
            ->throw();
    }
}
