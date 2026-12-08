<x-public-layout title="Application received">
    <div class="rounded-lg bg-white p-8 shadow-sm ring-1 ring-gray-200 text-center">
        <h1 class="text-2xl font-bold">Thank you!</h1>
        <p class="mt-2 text-gray-600">Your application for <strong>{{ $job->title }}</strong> has been received. The team will be in touch.</p>
        <a href="{{ route('jobs.index') }}" class="mt-6 inline-block text-indigo-600 hover:underline">Browse more jobs</a>
    </div>
</x-public-layout>
