@props(['href' => null])

@php($classes = 'inline-flex min-h-11 items-center justify-center rounded-control bg-primary px-5 py-2 text-center font-semibold text-white transition-colors hover:bg-ink')

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>{{ $slot }}</button>
@endif
