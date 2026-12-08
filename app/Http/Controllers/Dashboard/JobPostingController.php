<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\JobPostingRequest;
use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JobPostingController extends Controller
{
    public function create(): View
    {
        return view('dashboard.jobs.create');
    }

    public function store(JobPostingRequest $request): RedirectResponse
    {
        $job = $request->user()->company->jobs()->create($request->validated());

        return redirect()->route('dashboard.jobs.show', $job)->with('status', 'Job created as a draft.');
    }

    public function show(JobPosting $job): View
    {
        Gate::authorize('manage', $job);

        return view('dashboard.jobs.show', [
            'job' => $job,
            'applications' => $job->applications()->latest()->get(),
        ]);
    }

    public function edit(JobPosting $job): View
    {
        Gate::authorize('manage', $job);

        return view('dashboard.jobs.edit', ['job' => $job]);
    }

    public function update(JobPostingRequest $request, JobPosting $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $job->update($request->validated());

        return redirect()->route('dashboard.jobs.show', $job)->with('status', 'Job updated.');
    }
}
