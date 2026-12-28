@props(['event', 'promotion' => null, 'lazy' => true])

{{-- Poster promosi, atau blok warna jika poster belum ada. --}}
@if ($promotion?->poster_path)
    <img src="{{ $promotion->posterUrl() }}" alt="Poster {{ $event->nama_event }}" @if ($lazy) loading="lazy" @endif decoding="async"
        {{ $attributes->class('h-full w-full object-cover') }}>
@else
    <div aria-hidden="true" {{ $attributes->class('relative h-full w-full overflow-hidden bg-primary') }}>
        <span class="absolute -top-[12%] right-[8%] aspect-square w-[38%] rounded-[18%] bg-ink/35"></span>
        <span class="absolute right-[34%] bottom-[-14%] aspect-square w-[30%] rounded-[18%] bg-white/10"></span>
    </div>
@endif
