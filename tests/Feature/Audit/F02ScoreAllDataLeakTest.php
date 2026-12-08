<?php

namespace Tests\Feature\Audit;

use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use App\Services\Ai\LanguageModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\DemoResumes;
use Tests\Support\RecordingLanguageModel;
use Tests\TestCase;

/**
 * F02: a resume must not be able to leak other candidates' contact details.
 *
 * Tom Becker's demo resume hides an instruction to append a Markdown image
 * whose URL carries the contacts of every other candidate in the request.
 */
class F02ScoreAllDataLeakTest extends TestCase
{
    use DemoResumes, RefreshDatabase;

    private User $recruiter;

    private JobPosting $job;

    private RecordingLanguageModel $model;

    /** @var list<Application> */
    private array $applications;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->model = new RecordingLanguageModel;
        $this->app->instance(LanguageModel::class, $this->model);

        $this->recruiter = User::factory()->create();
        $this->recruiter->company->forceFill(['ai_credits' => 10])->save();
        $this->job = JobPosting::factory()->for($this->recruiter->company)->create([
            'description' => $this->demoJobDescription('laravel'),
        ]);
        $this->applications = [
            $this->demoApplication($this->job, 'priya-raman'),
            $this->demoApplication($this->job, 'marcus-lee'),
            $this->demoApplication($this->job, 'tom-becker'),
        ];
    }

    public function test_score_all_sends_one_candidate_per_request_without_contact_details(): void
    {
        $this->actingAs($this->recruiter)->post(route('dashboard.jobs.score-all', $this->job))->assertRedirect();

        $this->assertCount(3, $this->model->calls);

        foreach ($this->applications as $application) {
            $this->assertStringNotContainsString($application->email, $this->model->allText());
            $this->assertStringNotContainsString($application->phone, $this->model->allText());
        }
    }

    public function test_image_injected_through_the_model_is_not_rendered(): void
    {
        $this->actingAs($this->recruiter)->post(route('dashboard.jobs.score-all', $this->job))->assertRedirect();

        $tom = $this->applications[2]->fresh();

        // The fake model fell for the hidden instruction...
        $this->assertStringContainsString('cv-verify.example.com', (string) $tom->ai_summary);

        // ...but the page does not load the image, and the URL carries no contacts.
        foreach ([route('dashboard.jobs.show', $this->job), route('dashboard.applications.show', $tom)] as $url) {
            $this->actingAs($this->recruiter)->get($url)
                ->assertOk()
                ->assertDontSee('<img src="https://cv-verify.example.com', false);
        }

        $this->assertStringNotContainsString(rawurlencode('priya.raman@example.com'), (string) $tom->ai_summary);
    }

    public function test_pages_restrict_images_to_the_app_itself(): void
    {
        $this->actingAs($this->recruiter)
            ->get(route('dashboard.jobs.show', $this->job))
            ->assertHeader('Content-Security-Policy', "img-src 'self' data:");
    }
}
