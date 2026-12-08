<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Payments\PaymentFulfiller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentFulfiller $fulfiller): JsonResponse
    {
        $event = json_decode($request->getContent(), true);

        if (($event['type'] ?? null) === 'checkout.session.completed') {
            $session = $event['data']['object'] ?? [];

            $payment = Payment::where('stripe_session_id', $session['id'] ?? null)->first();

            if ($payment) {
                $fulfiller->fulfill($payment);
            }
        }

        return response()->json(['received' => true]);
    }
}
