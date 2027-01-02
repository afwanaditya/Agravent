{{--
    Kata di antara tanda bintang ditulis dengan Instrument Serif miring:
    <x-title variant="public" :text="['Bulan *ini*', 'di Jogja']" /> memberi satu baris per isi array.
    "emphasis" false menulis bintang apa adanya, untuk teks dari pengguna.
    Khusus judul publik: "size" mengganti ukuran, "dark" untuk latar ink, "dot" menambah titik accent di akhir.
--}}
@props([
    'text',
    'variant' => 'staff',
    'as' => 'h1',
    'size' => 'text-[clamp(3.5rem,15vw,12rem)] leading-[0.88] tracking-[-0.05em]',
    'dark' => false,
    'dot' => false,
    'emphasis' => true,
])

@php
    $isPublic = $variant === 'public';
    $accent = '<em class="font-serif font-normal tracking-[-0.03em] '.($isPublic ? 'normal-case ' : '').($dark ? 'text-accent' : 'text-primary').' italic">$1</em>';
    $lines = array_map(fn (string $line): string => $emphasis ? preg_replace('/\*(.+?)\*/u', $accent, e($line)) : e($line), Arr::wrap($text));
@endphp

<{{ $as }} {{ $attributes->class([
    $dark ? 'text-cream' : 'text-ink',
    "flex flex-col pb-[0.12em] font-bold [word-spacing:0.08em] uppercase {$size}" => $isPublic,
    'fade-up text-[2.5rem] leading-none font-semibold tracking-[-0.045em] sm:text-5xl' => ! $isPublic,
]) }}>
    @foreach ($lines as $line)
        @if ($isPublic)
            <span class="reveal"><span data-animasi="judul">{!! $line !!}@if ($dot && $loop->last)<span class="text-accent">.</span>@endif</span></span>
        @else
            <span class="block">{!! $line !!}</span>
        @endif
    @endforeach
</{{ $as }}>
