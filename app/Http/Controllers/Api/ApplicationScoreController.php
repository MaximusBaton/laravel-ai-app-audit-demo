<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\CandidateScorer;
use Illuminate\Http\JsonResponse;

class ApplicationScoreController extends Controller
{
    /**
     * Re-score an application, e.g. from an ATS or Zapier integration.
     */
    public function __invoke(Application $application, CandidateScorer $scorer): JsonResponse
    {
        $scorer->analyze($application);

        return response()->json($application->only(['id', 'ai_score', 'ai_summary', 'status']));
    }
}
