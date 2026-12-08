@props(['reason'])

<div {{ $attributes->merge(['class' => 'rounded-md bg-amber-50 p-4 text-sm text-amber-900']) }}>
    <p class="font-semibold">Needs manual review</p>
    <p class="mt-1">{{ $reason }}. Read the original resume before relying on the AI score.</p>
</div>
