<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicJobController extends Controller
{
    public function index(Request $request): View
    {
        $query = JobPosting::query()
            ->with('company')
            ->where('status', JobPosting::STATUS_PUBLISHED);

        if ($search = $request->input('q')) {
            $query->whereRaw("(title LIKE '%{$search}%' OR description LIKE '%{$search}%' OR location LIKE '%{$search}%')");
        }

        $sort = $request->input('sort', 'created_at');
        $direction = $request->input('direction', 'desc');

        $jobs = $query->orderByRaw("{$sort} {$direction}")->get();

        return view('jobs.index', [
            'jobs' => $jobs,
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function show(JobPosting $job): View
    {
        abort_unless($job->isPublished(), 404);

        return view('jobs.show', ['job' => $job->load('company')]);
    }
}
