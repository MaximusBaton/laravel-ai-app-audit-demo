<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Payment</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @if ($payment->status === 'paid')
                    <h3 class="text-lg font-semibold text-green-700">Thank you, your payment is complete.</h3>
                @else
                    <h3 class="text-lg font-semibold">Thank you! We are confirming your payment.</h3>
                    <p class="mt-1 text-sm text-gray-500">This usually takes a few seconds. Refresh the page to see the latest status.</p>
                @endif

                <p class="mt-4 text-sm text-gray-700">
                    @if ($payment->type === 'job_post' && $payment->job)
                        Job post: <a href="{{ route('dashboard.jobs.show', $payment->job) }}" class="text-indigo-600 hover:underline">{{ $payment->job->title }}</a> ({{ str_replace('_', ' ', $payment->job->status) }})
                    @else
                        {{ config('payments.credits_pack_size') }} AI scoring credits
                    @endif
                </p>

                <a href="{{ route('dashboard') }}" class="mt-6 inline-block text-sm text-indigo-600 hover:underline">Back to dashboard</a>
            </div>
        </div>
    </div>
</x-app-layout>
