@props(['event', 'promotion' => null])

{{-- Poster promosi, atau tanggal mulai berukuran besar jika poster belum ada. --}}
@if ($promotion?->poster_path)
    <img src="{{ $promotion->posterUrl() }}" alt="Poster {{ $event->nama_event }}" loading="lazy" decoding="async"
        {{ $attributes->class('h-full w-full object-cover') }}>
@else
    <div aria-hidden="true" {{ $attributes->class('flex h-full w-full flex-col items-center justify-center bg-teal-800 text-white') }}>
        <span class="text-5xl leading-none font-semibold tabular-nums">{{ $event->tanggal_mulai->day }}</span>
        <span class="mt-1.5">{{ $event->tanggal_mulai->locale('id')->translatedFormat('M Y') }}</span>
    </div>
@endif
