<?php

namespace Tests\Feature\Audit;

use App\Jobs\ScoreApplication;
use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use App\Services\Ai\LanguageModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

/**
 * F17: a failed AI call must give the credit back, exactly once.
 */
class F17CreditRefundTest extends TestCase
{
    use RefreshDatabase;

    private User $recruiter;

    private JobPosting $job;

    protected function setUp(): void
    {
        parent::setUp();

        $this->recruiter = User::factory()->create();
        $this->recruiter->company->forceFill(['ai_credits' => 5])->save();
        $this->job = JobPosting::factory()->for($this->recruiter->company)->create();
    }

    public function test_credit_is_returned_when_the_model_fails(): void
    {
        $this->modelIsDown();
        $application = Application::factory()->for($this->job, 'job')->create();

        $this->actingAs($this->recruiter)
            ->post(route('dashboard.applications.score', $application))
            ->assertSessionHas('error');

        $this->assertSame(5, $this->credits());
        $this->assertNull($application->fresh()->ai_score);
    }

    public function test_score_all_returns_credits_for_failed_applications(): void
    {
        $this->modelIsDown();
        Application::factory()->count(3)->for($this->job, 'job')->create();

        $this->actingAs($this->recruiter)->post(route('dashboard.jobs.score-all', $this->job));

        $this->assertSame(5, $this->credits());
    }

    public function test_credit_is_returned_only_once(): void
    {
        Queue::fake();
        $application = Application::factory()->for($this->job, 'job')->create();

        $this->actingAs($this->recruiter)->post(route('dashboard.applications.score', $application));
        $this->assertSame(4, $this->credits());

        $job = new ScoreApplication($application->id);
        $job->failed(new RuntimeException('API down'));
        $job->failed(new RuntimeException('API down'));

        $this->assertSame(5, $this->credits());
    }

    public function test_successful_scoring_keeps_the_credit(): void
    {
        $application = Application::factory()->for($this->job, 'job')->create(['resume_text' => 'PHP developer']);

        $this->actingAs($this->recruiter)->post(route('dashboard.applications.score', $application));

        $this->assertSame(4, $this->credits());
        $this->assertNotNull($application->fresh()->ai_score);

        // A late failure report after success must not refund the spent credit.
        (new ScoreApplication($application->id))->failed(new RuntimeException('late'));
        $this->assertSame(4, $this->credits());
    }

    public function test_application_already_being_scored_is_not_charged_again(): void
    {
        Queue::fake();
        $application = Application::factory()->for($this->job, 'job')->create();

        $this->actingAs($this->recruiter)->post(route('dashboard.applications.score', $application));
        $this->actingAs($this->recruiter)
            ->post(route('dashboard.applications.score', $application))
            ->assertSessionHas('error');

        $this->assertSame(4, $this->credits());
        Queue::assertPushed(ScoreApplication::class, 1);
    }

    private function modelIsDown(): void
    {
        $this->app->instance(LanguageModel::class, new class implements LanguageModel
        {
            public function complete(string $prompt, ?string $system = null): string
            {
                throw new RuntimeException('Anthropic API Connection Error');
            }
        });
    }

    private function credits(): int
    {
        return $this->recruiter->company->fresh()->ai_credits;
    }
}
