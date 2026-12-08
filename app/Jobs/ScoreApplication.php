<?php

namespace App\Jobs;

use App\Models\Application;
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

        if ($application !== null) {
            $scorer->analyze($application);
            $scorer->settle($application);
        }
    }

    /**
     * Called once, after the last attempt has failed.
     */
    public function failed(?Throwable $exception): void
    {
        app(CandidateScorer::class)->refund($this->applicationId);
    }
}
