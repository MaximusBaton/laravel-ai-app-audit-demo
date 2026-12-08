<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicJobController extends Controller
{
    private const SORTABLE = ['created_at', 'title'];

    public function index(Request $request): View
    {
        $query = JobPosting::query()
            ->with('company')
            ->where('status', JobPosting::STATUS_PUBLISHED);

        if ($search = $request->string('q')->trim()->toString()) {
            $like = '%'.addcslashes($search, '%_\\').'%';

            $query->where(function ($query) use ($like) {
                $query->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('location', 'like', $like);
            });
        }

        $sort = in_array($request->input('sort'), self::SORTABLE, true) ? $request->input('sort') : 'created_at';
        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

        $jobs = $query->orderBy($sort, $direction)->get();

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
