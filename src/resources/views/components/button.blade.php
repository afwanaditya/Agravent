@props(['variant' => 'primary', 'href' => null])

@php
    $classes = [
        'focus-ring inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center gap-2 rounded-full border-2 px-6 py-2 text-center font-semibold transition-colors duration-200 disabled:cursor-not-allowed disabled:opacity-50',
        match ($variant) {
            'primary' => 'border-ink bg-ink text-cream hover:border-primary hover:bg-primary',
            'secondary' => 'border-ink bg-transparent text-ink hover:bg-ink hover:text-cream',
            'success' => 'border-primary bg-primary text-white hover:border-ink hover:bg-ink',
            'danger' => 'border-danger bg-danger text-white hover:border-danger-text hover:bg-danger-text',
            'accent' => 'border-accent bg-accent text-ink hover:border-ink hover:bg-ink hover:text-accent',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>{{ $slot }}</button>
@endif
