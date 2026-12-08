<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResumeController extends Controller
{
    public function show(Application $application): StreamedResponse
    {
        Gate::authorize('manage', $application);

        $disk = Storage::disk('local');

        abort_unless($application->resume_path && $disk->exists($application->resume_path), 404);

        $extension = pathinfo($application->resume_path, PATHINFO_EXTENSION) ?: 'pdf';

        return $disk->download(
            $application->resume_path,
            Str::slug($application->name).'-resume.'.$extension,
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }
}
