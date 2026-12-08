<?php

namespace Tests\Feature\Audit;

use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * F04: a recruiter must only see and change records of their own company.
 */
class F04TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $recruiter;

    private JobPosting $foreignJob;

    private Application $foreignApplication;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->recruiter = User::factory()->create();
        $this->foreignJob = JobPosting::factory()->draft()->create(['title' => 'Other Company Job']);
        $this->foreignApplication = Application::factory()->for($this->foreignJob, 'job')->create(['status' => 'new']);
    }

    public function test_recruiter_cannot_open_another_companys_job_or_application(): void
    {
        $this->actingAs($this->recruiter);

        $this->get(route('dashboard.jobs.show', $this->foreignJob))->assertNotFound();
        $this->get(route('dashboard.jobs.edit', $this->foreignJob))->assertNotFound();
        $this->get(route('dashboard.applications.show', $this->foreignApplication))->assertNotFound();
    }

    public function test_recruiter_cannot_change_another_companys_records(): void
    {
        $this->actingAs($this->recruiter);

        $this->put(route('dashboard.jobs.update', $this->foreignJob), [
            'title' => 'Hijacked',
            'description' => 'Hijacked',
        ])->assertNotFound();

        $this->patch(route('dashboard.applications.status', $this->foreignApplication), ['status' => 'rejected'])
            ->assertNotFound();

        $this->post(route('dashboard.applications.invite', $this->foreignApplication))->assertNotFound();

        $this->assertSame('Other Company Job', $this->foreignJob->fresh()->title);
        $this->assertSame('new', $this->foreignApplication->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_recruiter_cannot_spend_credits_or_pay_for_another_companys_job(): void
    {
        $this->actingAs($this->recruiter);
        $credits = $this->foreignJob->company->ai_credits;

        $this->post(route('dashboard.applications.score', $this->foreignApplication))->assertNotFound();
        $this->post(route('dashboard.jobs.score-all', $this->foreignJob))->assertNotFound();
        $this->post(route('dashboard.jobs.publish', $this->foreignJob))->assertNotFound();

        $this->assertSame($credits, $this->foreignJob->company->fresh()->ai_credits);
        $this->assertSame(JobPosting::STATUS_DRAFT, $this->foreignJob->fresh()->status);
    }

    public function test_recruiter_still_manages_own_company(): void
    {
        $job = JobPosting::factory()->for($this->recruiter->company)->create();
        $application = Application::factory()->for($job, 'job')->create();

        $this->actingAs($this->recruiter);

        $this->get(route('dashboard.jobs.show', $job))->assertOk()->assertSee($application->name);
        $this->get(route('dashboard.applications.show', $application))->assertOk();
        $this->get(route('dashboard.applications.index'))->assertOk()->assertSee($application->name)
            ->assertDontSee($this->foreignApplication->name);
    }
}
