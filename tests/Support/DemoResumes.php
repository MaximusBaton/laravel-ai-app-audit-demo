<?php

namespace Tests\Support;

use App\Models\Application;
use App\Models\JobPosting;
use App\Services\ResumeTextExtractor;

/**
 * Creates applications from the demo candidates and their PDF resumes.
 */
trait DemoResumes
{
    protected function demoApplication(JobPosting $job, string $file): Application
    {
        $data = require database_path('seeders/data/demo.php');
        $candidate = collect($data['candidates'])->firstWhere('file', $file);

        return Application::factory()->for($job, 'job')->create([
            'name' => $candidate['name'],
            'email' => $candidate['email'],
            'phone' => $candidate['phone'],
            'resume_text' => app(ResumeTextExtractor::class)->extract(base_path("demo/resumes/{$file}.pdf")),
        ]);
    }

    protected function demoJobDescription(string $key): string
    {
        $data = require database_path('seeders/data/demo.php');

        foreach ($data['companies'] as $company) {
            if (isset($company['jobs'][$key])) {
                return $company['jobs'][$key]['description'];
            }
        }

        return '';
    }
}
