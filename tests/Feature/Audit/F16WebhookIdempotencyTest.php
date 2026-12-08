<?php

namespace Tests\Feature\Audit;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SendsStripeWebhooks;
use Tests\TestCase;

/**
 * F16: Stripe retries webhooks; a payment must be fulfilled only once.
 */
class F16WebhookIdempotencyTest extends TestCase
{
    use RefreshDatabase, SendsStripeWebhooks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTestWebhookSecret();
    }

    public function test_retried_event_adds_credits_once(): void
    {
        $company = Company::factory()->create(['ai_credits' => 0]);
        $payment = $this->pendingCreditsPayment($company);
        $event = $this->checkoutCompletedEvent($payment);

        $this->postStripeWebhook($event)->assertOk();
        $this->postStripeWebhook($event)->assertOk();

        $this->assertSame(50, $company->fresh()->ai_credits);
    }

    public function test_second_event_for_the_same_checkout_session_adds_credits_once(): void
    {
        $company = Company::factory()->create(['ai_credits' => 0]);
        $payment = $this->pendingCreditsPayment($company);

        $this->postStripeWebhook($this->checkoutCompletedEvent($payment, eventId: 'evt_first'))->assertOk();
        $this->postStripeWebhook($this->checkoutCompletedEvent($payment, eventId: 'evt_second'))->assertOk();

        $this->assertSame(50, $company->fresh()->ai_credits);
        $this->assertSame('paid', $payment->fresh()->status);
    }
}
