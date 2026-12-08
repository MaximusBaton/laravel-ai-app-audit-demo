<x-public-layout :title="$job->title">
    <a href="{{ route('jobs.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; All jobs</a>

    <div class="mt-4 grid gap-8 lg:grid-cols-3">
        <article class="lg:col-span-2 rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200">
            <h1 class="text-2xl font-bold">{{ $job->title }}</h1>
            <p class="mt-1 text-gray-600">{{ $job->company->name }} · {{ $job->location ?: 'Remote' }}</p>
            <div class="mt-6 whitespace-pre-line text-gray-800">{{ $job->description }}</div>
        </article>

        <section class="rounded-lg bg-white p-6 shadow-sm ring-1 ring-gray-200 h-fit">
            <h2 class="text-lg font-semibold">Apply for this job</h2>

            <form method="POST" action="{{ route('jobs.apply', $job) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf

                <div>
                    <x-input-label for="name" value="Full name" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name')" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="email" value="Email" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="phone" value="Phone" />
                    <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone')" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="resume" value="Resume (PDF, up to {{ config('hiring.resume_max_pages') }} pages, {{ intdiv(config('hiring.resume_max_kilobytes'), 1024) }} MB)" />
                    <input id="resume" name="resume" type="file" accept=".pdf,application/pdf" required
                           class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-700">
                    <x-input-error :messages="$errors->get('resume')" class="mt-2" />
                </div>

                <x-primary-button class="w-full justify-center">Submit application</x-primary-button>
            </form>
        </section>
    </div>
</x-public-layout>
