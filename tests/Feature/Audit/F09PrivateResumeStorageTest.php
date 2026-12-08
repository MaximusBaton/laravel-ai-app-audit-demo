<?php

namespace Tests\Feature\Audit;

use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * F09: resumes are personal data and must not be reachable by URL guessing.
 */
class F09PrivateResumeStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_resume_is_kept_off_the_public_disk_under_a_random_name(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $job = JobPosting::factory()->create();

        $this->post(route('jobs.apply', $job), [
            'name' => 'Casey Example',
            'email' => 'casey@example.com',
            'resume' => $this->pdfUpload(),
        ])->assertRedirect(route('jobs.applied', $job));

        $application = Application::sole();

        $this->assertSame([], Storage::disk('public')->allFiles());
        Storage::disk('local')->assertExists($application->resume_path);
        $this->assertDoesNotMatchRegularExpression('#^resumes/\d+\.\w+$#', $application->resume_path);
    }

    public function test_resume_download_requires_a_recruiter_of_the_same_company(): void
    {
        Storage::fake('local');
        $recruiter = User::factory()->create();
        $job = JobPosting::factory()->for($recruiter->company)->create();
        $application = Application::factory()->for($job, 'job')->create(['resume_path' => 'resumes/random-name.pdf']);
        Storage::disk('local')->put('resumes/random-name.pdf', '%PDF-1.4 test');

        $this->get(route('dashboard.applications.resume', $application))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard.applications.resume', $application))
            ->assertNotFound();

        $this->actingAs($recruiter)
            ->get(route('dashboard.applications.resume', $application))
            ->assertOk()
            ->assertDownload();
    }

    private function pdfUpload(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'cv');
        copy(base_path('demo/resumes/marcus-lee.pdf'), $path);

        return new UploadedFile($path, 'resume.pdf', 'application/pdf', null, true);
    }
}
