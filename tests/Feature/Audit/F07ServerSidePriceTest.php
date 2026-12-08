<?php

namespace Tests\Feature\Audit;

use App\Models\Company;
use App\Models\JobPosting;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SendsStripeWebhooks;
use Tests\TestCase;

/**
 * F07: prices come from the server, and the webhook checks the amount paid.
 */
class F07ServerSidePriceTest extends TestCase
{
    use RefreshDatabase, SendsStripeWebhooks;

    public function test_job_post_price_from_the_form_is_ignored(): void
    {
        $recruiter = User::factory()->create();
        $job = JobPosting::factory()->draft()->for($recruiter->company)->create();

        $this->actingAs($recruiter)
            ->post(route('dashboard.jobs.publish', $job), ['amount' => 1])
            ->assertRedirect();

        $this->assertSame(4900, Payment::sole()->amount);
    }

    public function test_credit_pack_price_from_the_form_is_ignored(): void
    {
        $recruiter = User::factory()->create();

        $this->actingAs($recruiter)
            ->post(route('dashboard.credits.checkout'), ['amount' => 1])
            ->assertRedirect();

        $this->assertSame(1900, Payment::sole()->amount);
    }

    public function test_webhook_with_wrong_amount_does_not_add_credits(): void
    {
        $this->useTestWebhookSecret();
        $company = Company::factory()->create(['ai_credits' => 0]);
        $payment = $this->pendingCreditsPayment($company, amount: 1);

        $this->postStripeWebhook($this->checkoutCompletedEvent($payment, ['amount_total' => 1]))->assertOk();

        $this->assertSame(0, $company->fresh()->ai_credits);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_webhook_with_wrong_currency_does_not_publish_the_job(): void
    {
        $this->useTestWebhookSecret();
        $job = JobPosting::factory()->draft()->create();
        $payment = $this->pendingJobPayment($job);

        $this->postStripeWebhook($this->checkoutCompletedEvent($payment, ['currency' => 'jpy']))->assertOk();

        $this->assertSame(JobPosting::STATUS_PENDING_PAYMENT, $job->fresh()->status);
    }
}
