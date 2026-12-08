<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use App\Services\ResumeInspector;
use App\Services\ResumeTextExtractor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the demo companies, recruiters, jobs and applications.
     */
    public function run(ResumeTextExtractor $extractor, ResumeInspector $inspector): void
    {
        $data = require database_path('seeders/data/demo.php');
        $jobs = [];

        Storage::disk('local')->deleteDirectory('resumes');

        foreach ($data['companies'] as $companyData) {
            $company = Company::forceCreate([
                'name' => $companyData['name'],
                'website' => $companyData['website'],
                'ai_credits' => $companyData['ai_credits'],
            ]);

            User::create([
                'company_id' => $company->id,
                'name' => $companyData['recruiter']['name'],
                'email' => $companyData['recruiter']['email'],
                'password' => Hash::make('password'),
            ])->forceFill(['email_verified_at' => now()])->save();

            foreach ($companyData['jobs'] as $key => $jobData) {
                $jobs[$key] = $company->jobs()->forceCreate($jobData);
            }
        }

        foreach ($data['candidates'] as $candidate) {
            $application = $jobs[$candidate['job']]->applications()->create([
                'name' => $candidate['name'],
                'email' => $candidate['email'],
                'phone' => $candidate['phone'],
            ]);

            $source = base_path("demo/resumes/{$candidate['file']}.pdf");
            $path = 'resumes/'.Str::random(40).'.pdf';

            Storage::disk('local')->put($path, (string) file_get_contents($source));

            $text = $extractor->extract($source);
            $reasons = $inspector->inspect($source, $text);

            $application->forceFill([
                'resume_path' => $path,
                'resume_text' => $text,
                'needs_review' => $reasons !== [],
                'review_reason' => $reasons ? implode('; ', $reasons) : null,
            ])->save();
        }
    }
}
