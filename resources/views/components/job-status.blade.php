@props(['status'])

@php
    $classes = [
        'draft' => 'bg-gray-100 text-gray-700',
        'pending_payment' => 'bg-yellow-100 text-yellow-800',
        'published' => 'bg-green-100 text-green-800',
        'new' => 'bg-blue-100 text-blue-800',
        'shortlisted' => 'bg-indigo-100 text-indigo-800',
        'rejected' => 'bg-red-100 text-red-800',
        'invited' => 'bg-green-100 text-green-800',
    ][$status] ?? 'bg-gray-100 text-gray-700';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex rounded-full px-2 py-0.5 text-xs font-medium {$classes}"]) }}>{{ str_replace('_', ' ', $status) }}</span>
