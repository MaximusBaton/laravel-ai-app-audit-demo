<?php

namespace Tests\Feature\Audit;

use App\Jobs\ScoreApplication;
use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * F18: AI scoring runs in the queue, lists do not query per row, and the
 * columns used for lookups are indexed.
 */
class F18PerformanceTest extends TestCase
{
    use RefreshDatabase;

    private User $recruiter;

    private JobPosting $job;

    protected function setUp(): void
    {
        parent::setUp();

        $this->recruiter = User::factory()->create();
        $this->recruiter->company->forceFill(['ai_credits' => 20])->save();
        $this->job = JobPosting::factory()->for($this->recruiter->company)->create();
    }

    public function test_score_button_queues_the_work_instead_of_calling_the_model_in_the_request(): void
    {
        Queue::fake();
        $application = Application::factory()->for($this->job, 'job')->create();

        $this->actingAs($this->recruiter)
            ->post(route('dashboard.applications.score', $application))
            ->assertRedirect();

        Queue::assertPushed(ScoreApplication::class, 1);
        $this->assertNull($application->fresh()->ai_score);
    }

    public function test_score_all_queues_one_job_per_application(): void
    {
        Queue::fake();
        Application::factory()->count(3)->for($this->job, 'job')->create();

        $this->actingAs($this->recruiter)
            ->post(route('dashboard.jobs.score-all', $this->job))
            ->assertRedirect();

        Queue::assertPushed(ScoreApplication::class, 3);
    }

    public function test_applications_list_does_not_query_per_row(): void
    {
        $otherJob = JobPosting::factory()->for($this->recruiter->company)->create();
        Application::factory()->for($this->job, 'job')->create();
        Application::factory()->for($otherJob, 'job')->create();

        $few = $this->countQueries(fn () => $this->actingAs($this->recruiter)->get(route('dashboard.applications.index'))->assertOk());

        foreach (range(1, 4) as $i) {
            $job = JobPosting::factory()->for($this->recruiter->company)->create();
            Application::factory()->count(2)->for($job, 'job')->create();
        }

        $many = $this->countQueries(fn () => $this->actingAs($this->recruiter)->get(route('dashboard.applications.index'))->assertOk());

        $this->assertSame($few, $many, 'The number of queries grows with the number of applications.');
    }

    public function test_applications_are_indexed_by_job_and_status(): void
    {
        $indexed = collect(Schema::getIndexes('applications'))->pluck('columns')->map(fn (array $columns) => $columns[0]);

        $this->assertContains('job_id', $indexed);
        $this->assertContains('status', $indexed);
    }

    private function countQueries(callable $callback): int
    {
        $count = 0;
        DB::listen(function () use (&$count) {
            $count++;
        });

        $callback();

        return $count;
    }
}
