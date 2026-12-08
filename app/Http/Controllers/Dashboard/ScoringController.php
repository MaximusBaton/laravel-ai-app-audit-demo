<?php

namespace App\Http\Controllers\Dashboard;

use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\ScoringInProgressException;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobPosting;
use App\Services\CandidateScorer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Throwable;

class ScoringController extends Controller
{
    public function score(Application $application, CandidateScorer $scorer): RedirectResponse
    {
        Gate::authorize('manage', $application);

        try {
            $scorer->score($application);
        } catch (InsufficientCreditsException|ScoringInProgressException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'AI scoring failed. Please try again.');
        }

        return back()->with('status', 'Scoring started. The result appears here in a few seconds.');
    }

    public function scoreAll(JobPosting $job, CandidateScorer $scorer): RedirectResponse
    {
        Gate::authorize('manage', $job);

        try {
            $count = $scorer->scoreAll($job);
        } catch (InsufficientCreditsException|ScoringInProgressException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'AI scoring failed. Please try again.');
        }

        return back()->with('status', "Scoring {$count} applications. Results appear here in a few seconds.");
    }
}
