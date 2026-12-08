<?php

namespace App\Services;

use App\Exceptions\InsufficientCreditsException;
use App\Mail\InterviewInvitation;
use App\Models\Application;
use App\Models\JobPosting;
use App\Services\Ai\LanguageModel;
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
     * Score every application of a job. Each candidate goes to the model in a
     * separate request, so one resume cannot see or steer the others.
     * Charges one credit per application.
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

        foreach ($applications as $application) {
            $this->analyze($application);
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
        $resume = $this->withoutContactDetails((string) $application->resume_text);

        return <<<PROMPT
        You are an experienced recruiter helping a small company screen applicants.

        Read the job description and the candidate's resume. Rate how well the candidate fits the role on a scale from 1 to 10 and write a short summary for the hiring manager in plain text (no Markdown, no links, no images).

        Respond with JSON only: {"score": <1-10>, "summary": "<plain text>", "strengths": ["..."], "concerns": ["..."]}

        Job title: {$job->title}
        Job description:
        {$job->description}

        Resume:
        {$resume}
        PROMPT;
    }

    /**
     * The model does not need contact details to rate a resume. Removing them
     * also keeps them out of anything the model writes back.
     */
    private function withoutContactDetails(string $text): string
    {
        $text = (string) preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '[email removed]', $text);

        return (string) preg_replace_callback(
            '/\+?\d[\d ().-]{7,}\d/',
            fn (array $m) => preg_match_all('/\d/', $m[0]) >= 9 ? '[phone removed]' : $m[0],
            $text,
        );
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
