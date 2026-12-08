@props(['text'])

{{-- Model output is untrusted: it is shown as plain text, never as HTML or Markdown. --}}
<div {{ $attributes->merge(['class' => 'ai-summary whitespace-pre-line break-words']) }}>{{ $text }}</div>
