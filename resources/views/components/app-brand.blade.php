@props(['href' => null, 'light' => false])

<a href="{{ $href ?? url('/') }}" {{ $attributes->class(['app-brand', 'app-brand-light' => $light]) }} aria-label="ITPath home">
    <svg width="28" height="30" viewBox="0 0 30 32" fill="none" aria-hidden="true">
        <path d="M6 25V16L23 7M6 16L23 25" stroke="currentColor" stroke-width="2"/>
        <circle cx="6" cy="26" r="4" fill="currentColor"/>
        <circle cx="6" cy="15" r="4" fill="currentColor"/>
        <circle cx="23" cy="6" r="4" fill="currentColor"/>
        <circle cx="23" cy="26" r="4" fill="currentColor"/>
    </svg>
    <span>IT<span class="app-brand-lightweight">Path</span><span class="app-brand-dot">.</span></span>
</a>
