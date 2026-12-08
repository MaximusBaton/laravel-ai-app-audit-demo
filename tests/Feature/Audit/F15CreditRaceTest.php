<?php

namespace Tests\Feature\Audit;

use App\Exceptions\InsufficientCreditsException;
use App\Models\Application;
use App\Models\Company;
use App\Models\JobPosting;
use App\Services\CandidateScorer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * F15: parallel requests must not spend more credits than the company has.
 *
 * True concurrency is hard to reproduce in PHPUnit, so these tests give two
 * requests the same stale balance, as happens when they run at the same time.
 */
class F15CreditRaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_last_credit_cannot_be_spent_twice(): void
    {
        Queue::fake();
        $company = Company::factory()->create(['ai_credits' => 1]);
        $job = JobPosting::factory()->for($company)->create();
        $ids = Application::factory()->count(2)->for($job, 'job')->create()->modelKeys();

        // Both "requests" load the company while it still has 1 credit.
        $first = Application::with('job.company')->findOrFail($ids[0]);
        $second = Application::with('job.company')->findOrFail($ids[1]);

        $scorer = app(CandidateScorer::class);
        $scorer->score($first);

        $rejected = false;

        try {
            $scorer->score($second);
        } catch (InsufficientCreditsException) {
            $rejected = true;
        }

        $this->assertSame(0, $company->fresh()->ai_credits);
        $this->assertTrue($rejected);
    }

    public function test_score_all_with_a_stale_balance_cannot_go_below_zero(): void
    {
        Queue::fake();
        $company = Company::factory()->create(['ai_credits' => 3]);
        $job = JobPosting::factory()->for($company)->create();
        Application::factory()->count(3)->for($job, 'job')->create();

        $job->load('company');

        // Another request spends a credit after this one loaded the company.
        Company::whereKey($company->id)->decrement('ai_credits');

        $rejected = false;

        try {
            app(CandidateScorer::class)->scoreAll($job);
        } catch (InsufficientCreditsException) {
            $rejected = true;
        }

        $this->assertSame(2, $company->fresh()->ai_credits);
        $this->assertTrue($rejected);
    }
}
