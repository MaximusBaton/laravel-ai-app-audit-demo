<?php

namespace App\Jobs;

use App\Models\Application;
use App\Services\CandidateScorer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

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
        }
    }
}
