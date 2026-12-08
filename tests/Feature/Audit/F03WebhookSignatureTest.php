<?php

namespace Tests\Feature\Audit;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SendsStripeWebhooks;
use Tests\TestCase;

/**
 * F03: only webhooks signed with the Stripe webhook secret may change payments.
 */
class F03WebhookSignatureTest extends TestCase
{
    use RefreshDatabase, SendsStripeWebhooks;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTestWebhookSecret();
        $this->company = Company::factory()->create(['ai_credits' => 0]);
    }

    public function test_unsigned_webhook_is_rejected(): void
    {
        $payment = $this->pendingCreditsPayment($this->company);

        $this->postStripeWebhook($this->checkoutCompletedEvent($payment), secret: null)->assertStatus(400);

        $this->assertSame(0, $this->company->fresh()->ai_credits);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_webhook_signed_with_another_secret_is_rejected(): void
    {
        $payment = $this->pendingCreditsPayment($this->company);

        $this->postStripeWebhook($this->checkoutCompletedEvent($payment), secret: 'attacker-guess')->assertStatus(400);

        $this->assertSame(0, $this->company->fresh()->ai_credits);
    }

    public function test_replayed_webhook_with_old_timestamp_is_rejected(): void
    {
        $payment = $this->pendingCreditsPayment($this->company);

        $this->postStripeWebhook($this->checkoutCompletedEvent($payment), timestamp: time() - 3600)->assertStatus(400);

        $this->assertSame(0, $this->company->fresh()->ai_credits);
    }

    public function test_webhook_is_rejected_when_no_secret_is_configured(): void
    {
        config(['services.stripe.webhook_secret' => '']);
        $payment = $this->pendingCreditsPayment($this->company);

        $this->postStripeWebhook($this->checkoutCompletedEvent($payment), secret: '')->assertServerError();

        $this->assertSame(0, $this->company->fresh()->ai_credits);
    }

    public function test_correctly_signed_webhook_adds_credits(): void
    {
        $payment = $this->pendingCreditsPayment($this->company);

        $this->postStripeWebhook($this->checkoutCompletedEvent($payment))->assertOk();

        $this->assertSame(50, $this->company->fresh()->ai_credits);
        $this->assertSame('paid', $payment->fresh()->status);
    }
}
