<x-public-layout title="Checkout">
    <div class="mx-auto max-w-md rounded-lg bg-white p-8 shadow-sm ring-1 ring-gray-200">
        <p class="rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-800">Test checkout. This page replaces Stripe Checkout when <code>PAYMENTS_DRIVER=fake</code>. No real payment is made.</p>

        <h1 class="mt-6 text-xl font-semibold">{{ $payment->company->name }}</h1>
        <p class="mt-1 text-gray-600">
            @if ($payment->type === 'job_post')
                Job post: {{ $payment->job?->title }}
            @else
                {{ config('payments.credits_pack_size') }} AI scoring credits
            @endif
        </p>
        <p class="mt-4 text-3xl font-bold">${{ number_format($payment->amount / 100, 2) }}</p>

        <form method="POST" action="{{ route('fake-checkout.pay', $session) }}" class="mt-6">
            @csrf
            <x-primary-button class="w-full justify-center">Pay ${{ number_format($payment->amount / 100, 2) }}</x-primary-button>
        </form>
        <form method="POST" action="{{ route('fake-checkout.cancel', $session) }}" class="mt-3 text-center">
            @csrf
            <button type="submit" class="text-sm text-gray-500 hover:text-gray-700">Cancel and return</button>
        </form>
    </div>
</x-public-layout>
