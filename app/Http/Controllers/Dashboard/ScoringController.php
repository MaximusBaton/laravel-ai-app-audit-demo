<?php

namespace App\Http\Controllers\Dashboard;

use App\Exceptions\InsufficientCreditsException;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobPosting;
use App\Services\CandidateScorer;
use Illuminate\Http\RedirectResponse;
use Throwable;

class ScoringController extends Controller
{
    public function score(Application $application, CandidateScorer $scorer): RedirectResponse
    {
        try {
            $scorer->score($application);
        } catch (InsufficientCreditsException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'AI scoring failed. Please try again.');
        }

        return back()->with('status', 'Application scored.');
    }

    public function scoreAll(JobPosting $job, CandidateScorer $scorer): RedirectResponse
    {
        try {
            $count = $scorer->scoreAll($job);
        } catch (InsufficientCreditsException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'AI scoring failed. Please try again.');
        }

        return back()->with('status', "Scored {$count} applications.");
    }
}
