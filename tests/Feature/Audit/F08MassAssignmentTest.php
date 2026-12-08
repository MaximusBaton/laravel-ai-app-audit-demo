<?php

namespace Tests\Feature\Audit;

use App\Models\Company;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F08: forms must only change the fields they show.
 */
class F08MassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_update_cannot_publish_the_job_or_move_it_to_another_company(): void
    {
        $recruiter = User::factory()->create();
        $job = JobPosting::factory()->draft()->for($recruiter->company)->create();
        $otherCompany = Company::factory()->create();

        $this->actingAs($recruiter)->put(route('dashboard.jobs.update', $job), [
            'title' => 'New title',
            'description' => 'New description',
            'status' => JobPosting::STATUS_PUBLISHED,
            'company_id' => $otherCompany->id,
        ])->assertRedirect();

        $job->refresh();
        $this->assertSame('New title', $job->title);
        $this->assertSame(JobPosting::STATUS_DRAFT, $job->status);
        $this->assertSame($recruiter->company_id, $job->company_id);
    }

    public function test_company_settings_cannot_change_ai_credits(): void
    {
        $recruiter = User::factory()->create();
        $recruiter->company->forceFill(['ai_credits' => 5])->save();

        $this->actingAs($recruiter)->put(route('dashboard.settings.update'), [
            'name' => 'Renamed Company',
            'website' => 'https://renamed.example.com',
            'ai_credits' => 100000,
        ])->assertRedirect();

        $company = $recruiter->company->fresh();
        $this->assertSame('Renamed Company', $company->name);
        $this->assertSame(5, $company->ai_credits);
    }

    public function test_new_jobs_start_as_drafts(): void
    {
        $recruiter = User::factory()->create();

        $this->actingAs($recruiter)->post(route('dashboard.jobs.store'), [
            'title' => 'Fresh job',
            'description' => 'Details',
            'status' => JobPosting::STATUS_PUBLISHED,
        ])->assertRedirect();

        $this->assertSame(JobPosting::STATUS_DRAFT, JobPosting::where('title', 'Fresh job')->value('status'));
    }
}
