<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use App\Rules\PdfPageLimit;
use App\Services\ResumeInspector;
use App\Services\ResumeTextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class JobApplicationController extends Controller
{
    public function store(Request $request, JobPosting $job, ResumeTextExtractor $extractor, ResumeInspector $inspector): RedirectResponse
    {
        abort_unless($job->isPublished(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'resume' => [
                'bail',
                'required',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf',
                'max:'.config('hiring.resume_max_kilobytes'),
                new PdfPageLimit((int) config('hiring.resume_max_pages')),
            ],
        ]);

        $application = $job->applications()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ]);

        $file = $request->file('resume');
        $path = $file->store('resumes', 'local');

        if ($path === false) {
            throw new RuntimeException('The resume could not be stored.');
        }

        $fullPath = Storage::disk('local')->path($path);

        try {
            $text = $extractor->extract($fullPath);
        } catch (Throwable) {
            $text = null;
        }

        $reasons = $inspector->inspect($fullPath, $text);

        $application->forceFill([
            'resume_path' => $path,
            'resume_text' => $text,
            'needs_review' => $reasons !== [],
            'review_reason' => $reasons ? implode('; ', $reasons) : null,
        ])->save();

        return redirect()->route('jobs.applied', $job);
    }

    public function applied(JobPosting $job): View
    {
        return view('jobs.applied', ['job' => $job]);
    }
}
