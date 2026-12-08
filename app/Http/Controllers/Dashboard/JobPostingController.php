<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JobPostingController extends Controller
{
    public function create(): View
    {
        return view('dashboard.jobs.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        $job = $request->user()->company->jobs()->create($data + ['status' => JobPosting::STATUS_DRAFT]);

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

    public function update(Request $request, JobPosting $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $request->validate($this->rules());

        $job->update($request->all());

        return redirect()->route('dashboard.jobs.show', $job)->with('status', 'Job updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
        ];
    }
}
