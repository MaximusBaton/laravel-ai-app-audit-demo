<?php

namespace Tests\Feature\Audit;

use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use App\Services\Ai\LanguageModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\RecordingLanguageModel;
use Tests\TestCase;

/**
 * F14: strangers must not be able to run up the AI bill.
 */
class F14DenialOfWalletTest extends TestCase
{
    use RefreshDatabase;

    private RecordingLanguageModel $model;

    private JobPosting $job;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->model = new RecordingLanguageModel;
        $this->app->instance(LanguageModel::class, $this->model);
        $this->job = JobPosting::factory()->create();
    }

    public function test_public_application_does_not_call_the_model(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cv');
        copy(base_path('demo/resumes/marcus-lee.pdf'), $path);

        $this->post(route('jobs.apply', $this->job), [
            'name' => 'Casey Example',
            'email' => 'casey@example.com',
            'resume' => new UploadedFile($path, 'resume.pdf', 'application/pdf', null, true),
        ])->assertRedirect(route('jobs.applied', $this->job));

        $this->assertCount(0, $this->model->calls);
        $this->assertNull(Application::sole()->ai_score);
    }

    public function test_scoring_api_requires_authentication(): void
    {
        $application = Application::factory()->for($this->job, 'job')->create();

        $this->postJson("/api/applications/{$application->id}/score")->assertUnauthorized();

        $this->assertCount(0, $this->model->calls);
    }

    public function test_public_applications_are_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post(route('jobs.apply', $this->job), [])->assertStatus(302);
        }

        $this->post(route('jobs.apply', $this->job), [])->assertTooManyRequests();
    }

    public function test_scoring_is_rate_limited(): void
    {
        Queue::fake();
        $recruiter = User::factory()->create();
        $recruiter->company->forceFill(['ai_credits' => 100])->save();
        $job = JobPosting::factory()->for($recruiter->company)->create();
        $application = Application::factory()->for($job, 'job')->create();

        foreach (range(1, 30) as $i) {
            $this->actingAs($recruiter)->post(route('dashboard.applications.score', $application))->assertStatus(302);
        }

        $this->actingAs($recruiter)->post(route('dashboard.applications.score', $application))->assertTooManyRequests();
    }

    public function test_only_a_limited_part_of_a_huge_resume_goes_to_the_model(): void
    {
        $recruiter = User::factory()->create();
        $recruiter->company->forceFill(['ai_credits' => 5])->save();
        $job = JobPosting::factory()->for($recruiter->company)->create();
        $application = Application::factory()->for($job, 'job')->create([
            'resume_text' => str_repeat('Laravel developer with PHP and MySQL experience. ', 5000),
        ]);

        $this->actingAs($recruiter)->post(route('dashboard.applications.score', $application));

        $this->assertCount(1, $this->model->calls);
        $this->assertLessThan(25000, mb_strlen($this->model->calls[0]['prompt']));
    }
}
