{{--
    "src" berupa path di folder public ("foto/sekaten.jpg") atau URL (diawali http atau "/"). Bila kosong atau
    berkasnya tidak ada, yang tampil hanya blok warna "tone" (primary atau primary-deep).
    "fit" contain menampilkan gambar utuh di atas blok warna itu. Foto yang langsung terlihat saat
    halaman dibuka memakai :lazy="false"; "priority" untuk satu foto terpentingnya.
--}}
@props(['src' => null, 'alt' => '', 'ratio' => '4/3', 'radius' => '22px', 'rotate' => 0, 'tone' => 'primary', 'lazy' => true, 'fit' => 'cover', 'priority' => false])

@php
    $isUrl = Str::startsWith((string) $src, ['http://', 'https://', '/']);
    $url = match (true) {
        blank($src) => null,
        $isUrl => $src,
        is_file(public_path($src)) => asset($src),
        default => null,
    };
@endphp

<div {{ $attributes
    ->class(['overflow-hidden', $tone === 'primary-deep' ? 'bg-primary-deep' : 'bg-primary'])
    ->style(["aspect-ratio: {$ratio}", "border-radius: {$radius}", "rotate: {$rotate}deg" => (float) $rotate !== 0.0]) }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $alt }}" @if ($lazy) loading="lazy" @endif @if ($priority) fetchpriority="high" @endif decoding="async" onerror="this.remove()"
            @class(['h-full w-full', $fit === 'contain' ? 'object-contain' : 'object-cover'])>
    @endif
</div>
