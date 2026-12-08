<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $application->name }}</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Applied for <a href="{{ route('dashboard.jobs.show', $application->job) }}" class="text-indigo-600 hover:underline">{{ $application->job->title }}</a>
                    · {{ $application->created_at->toDayDateTimeString() }}
                </p>
            </div>
            <x-job-status :status="$application->status" class="text-sm" />
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold">AI assessment</h3>
                        <form method="POST" action="{{ route('dashboard.applications.score', $application) }}">
                            @csrf
                            <x-secondary-button type="submit">Score with AI (1 credit)</x-secondary-button>
                        </form>
                    </div>

                    @if ($application->needs_review)
                        <x-review-warning :reason="$application->review_reason" class="mt-4" />
                    @endif

                    @if ($application->ai_score !== null)
                        <p class="mt-4 text-4xl font-bold">{{ $application->ai_score }}<span class="text-lg font-normal text-gray-500"> / 10</span></p>
                        <p class="text-xs text-gray-500">AI advice only. The AI never changes the status or contacts candidates.</p>
                        <x-ai-summary :text="$application->ai_summary" class="mt-3 text-sm text-gray-700" />

                        <div class="mt-4 grid gap-4 sm:grid-cols-2 text-sm">
                            <div>
                                <h4 class="font-semibold text-gray-900">Strengths</h4>
                                <ul class="mt-1 list-disc pl-5 text-gray-700">
                                    @forelse ($application->ai_strengths ?? [] as $item)
                                        <li>{{ $item }}</li>
                                    @empty
                                        <li class="list-none -ml-5 text-gray-400">—</li>
                                    @endforelse
                                </ul>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-900">Concerns</h4>
                                <ul class="mt-1 list-disc pl-5 text-gray-700">
                                    @forelse ($application->ai_concerns ?? [] as $item)
                                        <li>{{ $item }}</li>
                                    @empty
                                        <li class="list-none -ml-5 text-gray-400">—</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    @else
                        <p class="mt-4 text-sm text-gray-500">Not scored yet.</p>
                    @endif
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold">Resume</h3>
                    @if ($application->resume_path)
                        <a href="{{ route('dashboard.applications.resume', $application) }}" class="mt-2 inline-block text-sm text-indigo-600 hover:underline">Download original file</a>
                    @endif
                    <pre class="mt-4 whitespace-pre-wrap font-sans text-sm text-gray-700">{{ $application->resume_text ?: 'No text could be extracted from this file.' }}</pre>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm">
                    <h3 class="text-lg font-semibold">Contact</h3>
                    <p class="mt-2">{{ $application->email }}</p>
                    <p>{{ $application->phone }}</p>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold">Status</h3>
                    <form method="POST" action="{{ route('dashboard.applications.status', $application) }}" class="mt-3 flex gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="flex-1 rounded-md border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (\App\Models\Application::STATUSES as $status)
                                <option value="{{ $status }}" @selected($application->status === $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                        <x-secondary-button type="submit">Save</x-secondary-button>
                    </form>

                    <form method="POST" action="{{ route('dashboard.applications.invite', $application) }}" class="mt-4">
                        @csrf
                        <x-primary-button class="w-full justify-center">Invite to interview</x-primary-button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
