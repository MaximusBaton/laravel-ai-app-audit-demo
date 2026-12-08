<?php

namespace App\Jobs;

use App\Models\Application;
use App\Services\Ai\IncompleteResponseException;
use App\Services\CandidateScorer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Asks the model to score one application. Runs in the queue, so a slow
 * model or "Score all" on a big job never blocks a web request.
 */
class ScoreApplication implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    public int $timeout = 120;

    public function __construct(public int $applicationId) {}

    public function handle(CandidateScorer $scorer): void
    {
        $application = Application::find($this->applicationId);

        if ($application === null) {
            return;
        }

        try {
            $scorer->analyze($application);
        } catch (IncompleteResponseException $e) {
            // A refusal or a cut-off answer repeats on every retry: fail now,
            // which refunds the credit, instead of paying for two more calls.
            $this->fail($e);

            return;
        }

        $scorer->settle($application);
    }

    /**
     * Called once, after the last attempt has failed.
     */
    public function failed(?Throwable $exception): void
    {
        app(CandidateScorer::class)->refund($this->applicationId);
    }
}
