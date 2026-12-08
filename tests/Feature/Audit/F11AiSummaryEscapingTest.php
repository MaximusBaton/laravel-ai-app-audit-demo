<?php

namespace Tests\Feature\Audit;

use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F11: text produced by the model is untrusted and must be escaped.
 */
class F11AiSummaryEscapingTest extends TestCase
{
    use RefreshDatabase;

    private const SUMMARY = "Good fit.\n\n<img src=\"x\" onerror=\"alert(1)\">\n\n<script>alert(2)</script>\n\n[Open profile](javascript:alert(3))";

    public function test_application_page_escapes_html_from_the_model(): void
    {
        [$recruiter, $application] = $this->scoredApplication();

        $this->actingAs($recruiter)
            ->get(route('dashboard.applications.show', $application))
            ->assertOk()
            ->assertSee('Good fit.')
            ->assertDontSee('<img src="x"', false)
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertDontSee('href="javascript:', false);
    }

    public function test_job_page_escapes_html_from_the_model(): void
    {
        [$recruiter, $application] = $this->scoredApplication();

        $this->actingAs($recruiter)
            ->get(route('dashboard.jobs.show', $application->job))
            ->assertOk()
            ->assertSee('Good fit.')
            ->assertDontSee('<img src="x"', false)
            ->assertDontSee('<script>alert(2)</script>', false)
            ->assertDontSee('href="javascript:', false);
    }

    /**
     * @return array{0: User, 1: Application}
     */
    private function scoredApplication(): array
    {
        $recruiter = User::factory()->create();
        $job = JobPosting::factory()->for($recruiter->company)->create();
        $application = Application::factory()->for($job, 'job')->create([
            'ai_score' => 7,
            'ai_summary' => self::SUMMARY,
        ]);

        return [$recruiter, $application];
    }
}
