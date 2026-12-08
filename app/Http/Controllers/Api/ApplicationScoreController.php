<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\ScoringInProgressException;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\CandidateScorer;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ApplicationScoreController extends Controller
{
    /**
     * Queue scoring of an application, e.g. from an ATS integration. Same
     * rules as the dashboard: signed-in recruiter, own company, one credit.
     */
    public function __invoke(Application $application, CandidateScorer $scorer): JsonResponse
    {
        Gate::authorize('manage', $application);

        try {
            $scorer->score($application);
        } catch (InsufficientCreditsException|ScoringInProgressException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(['id' => $application->id, 'status' => 'queued'], 202);
    }
}
