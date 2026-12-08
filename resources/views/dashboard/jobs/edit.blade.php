<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit job</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('dashboard.jobs.update', $job) }}" class="bg-white shadow-sm sm:rounded-lg p-6">
                @csrf
                @method('PUT')
                @include('dashboard.jobs.form', ['job' => $job])
                <x-primary-button class="mt-6">Save</x-primary-button>
            </form>
        </div>
    </div>
</x-app-layout>
