<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">All applications</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <table class="w-full text-sm">
                    <thead class="text-left text-gray-500">
                        <tr>
                            <th class="py-2">Candidate</th>
                            <th class="py-2">Job</th>
                            <th class="py-2">Status</th>
                            <th class="py-2 text-right">AI score</th>
                            <th class="py-2 text-right">Received</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($applications as $application)
                            <tr>
                                <td class="py-3">
                                    <a href="{{ route('dashboard.applications.show', $application) }}" class="font-medium text-indigo-600 hover:underline">{{ $application->name }}</a>
                                    <div class="text-gray-500">{{ $application->email }}</div>
                                </td>
                                <td class="py-3">{{ $application->job->title }}</td>
                                <td class="py-3"><x-job-status :status="$application->status" /></td>
                                <td class="py-3 text-right">{{ $application->ai_score ?? '—' }}</td>
                                <td class="py-3 text-right text-gray-500">{{ $application->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-3 text-gray-500">No applications yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
