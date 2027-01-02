{{-- "href" menjadikan seluruh kartu tautan; "hover" membuatnya naik saat disentuh kursor. --}}
@props(['href' => null, 'hover' => false])

@php
    $tag = $href ? 'a' : 'div';
    $classes = ['rounded-card border-2 border-ink bg-white p-6 text-ink', 'card-hover' => $hover || $href, 'focus-ring block' => $href];
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class($classes) }}>{{ $slot }}</{{ $tag }}>
