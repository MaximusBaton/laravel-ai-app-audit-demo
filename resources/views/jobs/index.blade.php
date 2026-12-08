<x-public-layout title="Jobs">
    <h1 class="text-3xl font-bold">Open positions</h1>
    <p class="mt-2 text-gray-600">Jobs at small companies, posted by their own teams.</p>

    <form method="GET" action="{{ route('jobs.index') }}" class="mt-6 flex flex-wrap gap-3">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search title, description or location"
               class="flex-1 min-w-64 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <select name="sort" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="created_at" @selected($sort === 'created_at')>Newest</option>
            <option value="title" @selected($sort === 'title')>Title</option>
        </select>
        <select name="direction" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="desc" @selected($direction === 'desc')>Descending</option>
            <option value="asc" @selected($direction === 'asc')>Ascending</option>
        </select>
        <x-primary-button>Search</x-primary-button>
    </form>

    <div class="mt-8 space-y-4">
        @forelse ($jobs as $job)
            <a href="{{ route('jobs.show', $job) }}" class="block rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200 hover:ring-indigo-300">
                <div class="flex items-baseline justify-between gap-4">
                    <h2 class="text-lg font-semibold">{{ $job->title }}</h2>
                    <span class="text-sm text-gray-500">{{ $job->created_at->diffForHumans() }}</span>
                </div>
                <p class="mt-1 text-sm text-gray-600">{{ $job->company->name }} · {{ $job->location ?: 'Remote' }}</p>
                <p class="mt-3 text-sm text-gray-700">{{ Str::limit($job->description, 180) }}</p>
            </a>
        @empty
            <p class="text-gray-600">No jobs found.</p>
        @endforelse
    </div>
</x-public-layout>
