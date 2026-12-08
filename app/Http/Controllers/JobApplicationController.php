<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use App\Services\CandidateScorer;
use App\Services\ResumeTextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class JobApplicationController extends Controller
{
    public function store(Request $request, JobPosting $job, ResumeTextExtractor $extractor, CandidateScorer $scorer): RedirectResponse
    {
        abort_unless($job->isPublished(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'resume' => ['required', 'file'],
        ]);

        $application = $job->applications()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);

        $file = $request->file('resume');
        $path = $file->storeAs('resumes', $application->id.'.'.$file->getClientOriginalExtension(), 'public');

        try {
            $text = $extractor->extract(Storage::disk('public')->path($path));
        } catch (Throwable) {
            $text = null;
        }

        $application->update([
            'resume_path' => $path,
            'resume_text' => $text,
        ]);

        // Give recruiters a first AI assessment as soon as the application arrives.
        if ($text) {
            try {
                $scorer->analyze($application);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('jobs.applied', $job);
    }

    public function applied(JobPosting $job): View
    {
        return view('jobs.applied', ['job' => $job]);
    }
}
