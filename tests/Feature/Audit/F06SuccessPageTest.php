<?php

namespace Tests\Feature\Audit;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SendsStripeWebhooks;
use Tests\TestCase;

/**
 * F06: only a verified webhook marks a payment as paid; the success page
 * just shows the current status.
 */
class F06SuccessPageTest extends TestCase
{
    use RefreshDatabase, SendsStripeWebhooks;

    public function test_opening_the_success_url_does_not_publish_an_unpaid_job(): void
    {
        $recruiter = User::factory()->create();
        $job = JobPosting::factory()->draft()->for($recruiter->company)->create();
        $payment = $this->pendingJobPayment($job);

        $this->actingAs($recruiter)
            ->get(route('billing.success', ['session_id' => $payment->stripe_session_id]))
            ->assertOk()
            ->assertSee('We are confirming your payment');

        $this->assertSame(JobPosting::STATUS_PENDING_PAYMENT, $job->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_success_page_shows_the_result_of_the_webhook(): void
    {
        $this->useTestWebhookSecret();
        $recruiter = User::factory()->create();
        $job = JobPosting::factory()->draft()->for($recruiter->company)->create();
        $payment = $this->pendingJobPayment($job);

        $this->postStripeWebhook($this->checkoutCompletedEvent($payment))->assertOk();

        $this->actingAs($recruiter)
            ->get(route('billing.success', ['session_id' => $payment->stripe_session_id]))
            ->assertOk()
            ->assertSee('your payment is complete');

        $this->assertSame(JobPosting::STATUS_PUBLISHED, $job->fresh()->status);
    }

    public function test_success_page_of_another_company_is_not_found(): void
    {
        $job = JobPosting::factory()->draft()->create();
        $payment = $this->pendingJobPayment($job);

        $this->actingAs(User::factory()->create())
            ->get(route('billing.success', ['session_id' => $payment->stripe_session_id]))
            ->assertNotFound();

        $this->assertSame(JobPosting::STATUS_PENDING_PAYMENT, $job->fresh()->status);
    }
}
