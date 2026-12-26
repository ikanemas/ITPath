@props(['text', 'focusable' => true])

@php($explanationId = 'explanation-'.Illuminate\Support\Str::uuid())

<span {{ $attributes->class(['explanation']) }} @if ($focusable) tabindex="0" @endif aria-describedby="{{ $explanationId }}">
    {{ $slot }}
    <span id="{{ $explanationId }}" class="explanation-text" role="tooltip">{{ $text }}</span>
</span>
