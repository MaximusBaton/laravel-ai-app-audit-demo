@props(['text'])

{{-- Model output is untrusted: raw HTML is escaped and javascript: links are dropped. --}}
<div {{ $attributes->merge(['class' => 'ai-summary']) }}>{!! Str::markdown($text ?? '', ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}</div>
