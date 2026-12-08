<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Payments\PaymentFulfiller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    /**
     * Events signed more than this many seconds ago are rejected as replays.
     */
    private const TOLERANCE_SECONDS = 300;

    public function __invoke(Request $request, PaymentFulfiller $fulfiller): JsonResponse
    {
        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret === '') {
            Log::error('Stripe webhook received, but STRIPE_WEBHOOK_SECRET is not set.');

            return response()->json(['error' => 'Webhook is not configured.'], 500);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
                self::TOLERANCE_SECONDS,
            );
        } catch (SignatureVerificationException|UnexpectedValueException) {
            return response()->json(['error' => 'Invalid signature.'], 400);
        }

        $session = $event->data->object ?? null;

        if ($event->type === 'checkout.session.completed' && $session instanceof Session) {

            $payment = Payment::where('stripe_session_id', $session->id)->first();

            if ($payment && ! $this->amountMatches($payment, $session->amount_total, $session->currency)) {
                Log::warning('Stripe checkout amount does not match the price.', [
                    'payment_id' => $payment->id,
                    'expected' => $payment->expectedAmount(),
                    'paid' => $session->amount_total,
                    'currency' => $session->currency,
                ]);
            } elseif ($payment) {
                $fulfiller->fulfill($payment);
            }
        }

        return response()->json(['received' => true]);
    }

    private function amountMatches(Payment $payment, mixed $amountTotal, mixed $currency): bool
    {
        return (int) $amountTotal === $payment->expectedAmount()
            && strtolower((string) $currency) === strtolower((string) config('payments.currency'));
    }
}
