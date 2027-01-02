@props(['previous', 'current', 'next', 'size' => 'size-12'])

@php($circle = "focus-ring flex {$size} items-center justify-center rounded-full border-2 border-ink transition-colors")

<nav aria-label="Navigasi bulan" {{ $attributes->class('flex items-center gap-2') }}>
    <a href="{{ $previous }}" rel="prev" aria-label="Bulan sebelumnya" class="{{ $circle }} hover:bg-ink hover:text-cream">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="m15 5-7 7 7 7" /></svg>
    </a>
    <x-button variant="secondary" :href="$current" class="min-h-12 whitespace-nowrap">Bulan ini</x-button>
    <a href="{{ $next }}" rel="next" aria-label="Bulan berikutnya" class="{{ $circle }} bg-ink text-cream hover:border-primary hover:bg-primary">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="m9 5 7 7-7 7" /></svg>
    </a>
</nav>
