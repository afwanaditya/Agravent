{{--
    Kata di antara tanda bintang ditulis dengan Instrument Serif miring:
    <x-title variant="public" :text="['Bulan *ini*', 'di Jogja']" /> memberi satu baris per isi array.
--}}
@props(['text', 'variant' => 'staff', 'as' => 'h1'])

@php
    $isPublic = $variant === 'public';
    $accent = '<em class="font-serif font-normal tracking-[-0.03em] '.($isPublic ? 'normal-case ' : '').'text-primary italic">$1</em>';
    $lines = array_map(fn (string $line): string => preg_replace('/\*(.+?)\*/u', $accent, e($line)), Arr::wrap($text));
@endphp

<{{ $as }} {{ $attributes->class([
    'text-ink',
    'flex flex-col text-[clamp(3.5rem,15vw,12rem)] leading-[0.88] font-bold tracking-[-0.05em] [word-spacing:0.08em] uppercase' => $isPublic,
    'fade-up text-[2.5rem] leading-none font-semibold tracking-[-0.045em] sm:text-5xl' => ! $isPublic,
]) }}>
    @foreach ($lines as $line)
        @if ($isPublic)
            <span class="reveal"><span data-animasi="judul">{!! $line !!}</span></span>
        @else
            <span class="block">{!! $line !!}</span>
        @endif
    @endforeach
</{{ $as }}>
