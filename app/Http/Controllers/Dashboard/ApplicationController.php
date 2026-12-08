<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Mail\InterviewInvitation;
use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $jobIds = $request->user()->company->jobs()->pluck('id');

        return view('dashboard.applications.index', [
            'applications' => Application::with('job')->whereIn('job_id', $jobIds)->latest()->get(),
        ]);
    }

    public function show(Application $application): View
    {
        Gate::authorize('manage', $application);

        return view('dashboard.applications.show', ['application' => $application]);
    }

    public function updateStatus(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('manage', $application);

        $data = $request->validate([
            'status' => ['required', Rule::in(Application::STATUSES)],
        ]);

        $application->update($data);

        return back()->with('status', 'Status updated.');
    }

    public function invite(Application $application): RedirectResponse
    {
        Gate::authorize('manage', $application);

        Mail::to($application->email)->send(new InterviewInvitation($application));

        $application->update(['status' => 'invited']);

        return back()->with('status', 'Interview invitation sent to '.$application->email.'.');
    }
}
