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
        $candidate = null;

        foreach ($this->demoData()['candidates'] as $item) {
            if ($item['file'] === $file) {
                $candidate = $item;
            }
        }

        $this->assertNotNull($candidate, "Unknown demo candidate {$file}.");

        return Application::factory()->for($job, 'job')->create([
            'name' => $candidate['name'],
            'email' => $candidate['email'],
            'phone' => $candidate['phone'],
            'resume_text' => app(ResumeTextExtractor::class)->extract(base_path("demo/resumes/{$file}.pdf")),
        ]);
    }

    protected function demoJobDescription(string $key): string
    {
        foreach ($this->demoData()['companies'] as $company) {
            if (isset($company['jobs'][$key])) {
                return $company['jobs'][$key]['description'];
            }
        }

        return '';
    }

    /**
     * @return array{companies: list<array{jobs: array<string, array{description: string}>}>, candidates: list<array{file: string, name: string, email: string, phone: string}>}
     */
    private function demoData(): array
    {
        return require database_path('seeders/data/demo.php');
    }
}
