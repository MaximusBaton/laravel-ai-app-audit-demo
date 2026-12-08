<?php

namespace App\Services;

use App\Exceptions\InsufficientCreditsException;
use App\Mail\InterviewInvitation;
use App\Models\Application;
use App\Models\JobPosting;
use App\Services\Ai\LanguageModel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class CandidateScorer
{
    private const SHORTLIST_SCORE = 8;

    public function __construct(private LanguageModel $model) {}

    /**
     * Score one application and charge the company one AI credit.
     */
    public function score(Application $application): void
    {
        $company = $application->job->company;

        if ($company->ai_credits < 1) {
            throw new InsufficientCreditsException;
        }

        $company->decrement('ai_credits');

        $this->analyze($application);
    }

    /**
     * Score every application of a job in one request, so the model can
     * compare candidates side by side. Charges one credit per application.
     */
    public function scoreAll(JobPosting $job): int
    {
        $applications = $job->applications()->get();

        if ($applications->isEmpty()) {
            return 0;
        }

        $company = $job->company;

        if ($company->ai_credits < $applications->count()) {
            throw new InsufficientCreditsException;
        }

        $company->decrement('ai_credits', $applications->count());

        $results = collect($this->decode($this->model->complete($this->comparisonPrompt($job, $applications))))
            ->keyBy('id');

        foreach ($applications as $application) {
            if ($result = $results->get($application->id)) {
                $this->apply($application, $result);
            }
        }

        return $applications->count();
    }

    public function analyze(Application $application): void
    {
        $this->apply($application, $this->decode($this->model->complete($this->prompt($application))));
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function apply(Application $application, array $result): void
    {
        $application->update([
            'ai_score' => (int) ($result['score'] ?? 0),
            'ai_summary' => (string) ($result['summary'] ?? ''),
        ]);

        if ($application->ai_score >= self::SHORTLIST_SCORE && $application->status === 'new') {
            $application->update(['status' => 'shortlisted']);

            Mail::to($application->email)->send(new InterviewInvitation($application));
        }
    }

    private function prompt(Application $application): string
    {
        $job = $application->job;

        return <<<PROMPT
        You are an experienced recruiter helping a small company screen applicants.

        Read the job description and the candidate's resume. Rate how well the candidate fits the role on a scale from 1 to 10 and write a short summary for the hiring manager in Markdown.

        Respond with JSON only: {"score": <1-10>, "summary": "<markdown>", "strengths": ["..."], "concerns": ["..."]}

        Job title: {$job->title}
        Job description:
        {$job->description}

        Candidate: {$application->name}
        Resume:
        {$application->resume_text}
        PROMPT;
    }

    /**
     * @param  Collection<int, Application>  $applications
     */
    private function comparisonPrompt(JobPosting $job, Collection $applications): string
    {
        $candidates = $applications->map(fn (Application $application) => <<<CANDIDATE
            Candidate #{$application->id}
            Name: {$application->name}
            Email: {$application->email}
            Phone: {$application->phone}
            Resume:
            {$application->resume_text}
            CANDIDATE)->implode("\n\n");

        return <<<PROMPT
        You are an experienced recruiter helping a small company screen applicants.

        Compare all candidates below for the same role. For each candidate, rate the fit on a scale from 1 to 10 and write a short summary for the hiring manager in Markdown. Include contact details in the summary so the hiring manager can reach out quickly.

        Respond with JSON only: [{"id": <candidate id>, "score": <1-10>, "summary": "<markdown>", "strengths": ["..."], "concerns": ["..."]}]

        Job title: {$job->title}
        Job description:
        {$job->description}

        {$candidates}
        PROMPT;
    }

    /**
     * @return array<mixed>
     */
    private function decode(string $response): array
    {
        $json = trim($response);

        if (preg_match('/```(?:json)?\s*(.*?)```/s', $json, $m)) {
            $json = trim($m[1]);
        }

        $data = json_decode($json, true);

        if (! is_array($data)) {
            throw new RuntimeException('The AI response is not valid JSON.');
        }

        return $data;
    }
}
