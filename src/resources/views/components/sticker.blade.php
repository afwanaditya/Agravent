{{-- Teks diulang sampai cukup panjang untuk mengisi lingkaran. Slot opsional tampil diam di tengah. --}}
@props(['text', 'size' => 136])

@php
    $id = 'stiker-'.Str::random(8);
    $unit = $text.' · ';
    $circleText = str_repeat($unit, max(1, (int) round(38 / mb_strlen($unit))));
@endphp

<div role="img" aria-label="{{ $text }}" {{ $attributes->class('relative shrink-0 rounded-full bg-accent text-ink')->style(["width: {$size}px", "height: {$size}px"]) }}>
    <svg aria-hidden="true" viewBox="0 0 136 136" class="h-full w-full">
        <defs><path id="{{ $id }}" d="M68 68m-50 0a50 50 0 1 1 100 0a50 50 0 1 1 -100 0" /></defs>
        <g class="spin">
            <text fill="currentColor" font-size="13" font-weight="600" class="uppercase">
                <textPath href="#{{ $id }}" textLength="312" lengthAdjust="spacing" xml:space="preserve">{{ $circleText }}</textPath>
            </text>
        </g>
    </svg>
    @if ($slot->isNotEmpty())
        <div aria-hidden="true" class="absolute inset-0 grid place-items-center">{{ $slot }}</div>
    @endif
</div>
