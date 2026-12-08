<?php

namespace Tests\Support;

use App\Models\Company;
use App\Models\JobPosting;
use App\Models\Payment;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Builds and signs Stripe-style webhook events the same way Stripe does.
 */
trait SendsStripeWebhooks
{
    protected const WEBHOOK_SECRET = 'test-webhook-secret';

    protected function useTestWebhookSecret(): void
    {
        config(['services.stripe.webhook_secret' => self::WEBHOOK_SECRET]);
    }

    protected function pendingCreditsPayment(Company $company, int $amount = 1900): Payment
    {
        return Payment::create([
            'company_id' => $company->id,
            'type' => Payment::TYPE_CREDITS,
            'amount' => $amount,
            'currency' => 'usd',
            'stripe_session_id' => 'fake_cs_'.Str::random(24),
        ]);
    }

    protected function pendingJobPayment(JobPosting $job, int $amount = 4900): Payment
    {
        $job->forceFill(['status' => JobPosting::STATUS_PENDING_PAYMENT])->save();

        return Payment::create([
            'company_id' => $job->company_id,
            'job_id' => $job->id,
            'type' => Payment::TYPE_JOB_POST,
            'amount' => $amount,
            'currency' => 'usd',
            'stripe_session_id' => 'fake_cs_'.Str::random(24),
        ]);
    }

    /**
     * @param  array<string, mixed>  $session
     * @return array<string, mixed>
     */
    protected function checkoutCompletedEvent(Payment $payment, array $session = [], ?string $eventId = null): array
    {
        return [
            'id' => $eventId ?? 'evt_test_'.Str::random(24),
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'created' => time(),
            'data' => [
                'object' => $session + [
                    'id' => $payment->stripe_session_id,
                    'object' => 'checkout.session',
                    'amount_total' => $payment->amount,
                    'currency' => $payment->currency,
                    'payment_status' => 'paid',
                    'metadata' => ['payment_id' => (string) $payment->id],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $event
     * @return TestResponse<Response>
     */
    protected function postStripeWebhook(array $event, ?string $secret = self::WEBHOOK_SECRET, ?int $timestamp = null): TestResponse
    {
        $payload = (string) json_encode($event);
        $server = ['CONTENT_TYPE' => 'application/json'];

        if ($secret !== null) {
            $timestamp ??= time();
            $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
            $server['HTTP_STRIPE_SIGNATURE'] = "t={$timestamp},v1={$signature}";
        }

        return $this->call('POST', '/stripe/webhook', [], [], [], $server, $payload);
    }
}
