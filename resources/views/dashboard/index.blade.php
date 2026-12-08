<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $company->name }}</h2>
            <a href="{{ route('dashboard.jobs.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">New job</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold">Jobs</h3>

                    <table class="mt-4 w-full text-sm">
                        <thead class="text-left text-gray-500">
                            <tr>
                                <th class="py-2">Title</th>
                                <th class="py-2">Status</th>
                                <th class="py-2 text-right">Applications</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($jobs as $job)
                                <tr>
                                    <td class="py-3"><a href="{{ route('dashboard.jobs.show', $job) }}" class="font-medium text-indigo-600 hover:underline">{{ $job->title }}</a></td>
                                    <td class="py-3"><x-job-status :status="$job->status" /></td>
                                    <td class="py-3 text-right">{{ $job->applications_count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-3 text-gray-500">No jobs yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold">AI scoring credits</h3>
                    <p class="mt-2 text-4xl font-bold">{{ $company->ai_credits }}</p>
                    <p class="mt-1 text-sm text-gray-500">One credit scores one application.</p>

                    <form method="POST" action="{{ route('dashboard.credits.checkout') }}" class="mt-4">
                        @csrf
                        <input type="hidden" name="amount" value="{{ config('payments.credits_pack_price') }}">
                        <x-primary-button>Buy {{ config('payments.credits_pack_size') }} credits &mdash; ${{ number_format(config('payments.credits_pack_price') / 100, 2) }}</x-primary-button>
                    </form>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold">Recent payments</h3>
                    <ul class="mt-3 space-y-2 text-sm">
                        @forelse ($payments as $payment)
                            <li class="flex justify-between">
                                <span>{{ $payment->type === 'credits' ? 'AI credits' : 'Job post: '.($payment->job?->title ?? '—') }}</span>
                                <span class="text-gray-500">${{ number_format($payment->amount / 100, 2) }} · {{ $payment->status }}</span>
                            </li>
                        @empty
                            <li class="text-gray-500">No payments yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
