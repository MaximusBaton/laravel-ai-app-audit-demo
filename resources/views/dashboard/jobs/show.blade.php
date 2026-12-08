<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $job->title }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $job->location ?: 'Remote' }} · <x-job-status :status="$job->status" /></p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('dashboard.jobs.edit', $job) }}" class="text-sm text-gray-600 hover:text-gray-900">Edit</a>
                @if ($job->isPublished())
                    <a href="{{ route('jobs.show', $job) }}" class="text-sm text-gray-600 hover:text-gray-900">View public page</a>
                @else
                    <form method="POST" action="{{ route('dashboard.jobs.publish', $job) }}">
                        @csrf
                        <x-primary-button>Publish &mdash; ${{ number_format(config('payments.job_post_price') / 100, 2) }}</x-primary-button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold">Applications ({{ $applications->count() }})</h3>
                    @if ($applications->isNotEmpty())
                        <form method="POST" action="{{ route('dashboard.jobs.score-all', $job) }}">
                            @csrf
                            <x-secondary-button type="submit">Score all with AI ({{ $applications->count() }} credits)</x-secondary-button>
                        </form>
                    @endif
                </div>

                <div class="mt-4 divide-y divide-gray-100">
                    @forelse ($applications as $application)
                        <div class="py-4 flex gap-6">
                            <div class="w-16 shrink-0 text-center">
                                @if ($application->ai_score !== null)
                                    <div class="text-2xl font-bold">{{ $application->ai_score }}</div>
                                    <div class="text-xs text-gray-500">/ 10</div>
                                @else
                                    <div class="text-sm text-gray-400">—</div>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('dashboard.applications.show', $application) }}" class="font-medium text-indigo-600 hover:underline">{{ $application->name }}</a>
                                    <x-job-status :status="$application->status" />
                                    @if ($application->needs_review)
                                        <span class="inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Needs manual review</span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-500">{{ $application->email }} · {{ $application->phone }}</p>
                                @if ($application->ai_summary)
                                    <x-ai-summary :text="$application->ai_summary" class="mt-2 text-sm text-gray-700" />
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-gray-500">No applications yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
