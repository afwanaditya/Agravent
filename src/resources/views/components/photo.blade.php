{{--
    "src" berupa path di folder public ("foto/sekaten.jpg") atau URL (diawali http atau "/"). Bila kosong atau
    berkasnya tidak ada, yang tampil blok warna "tone" (primary atau primary-deep) dengan ikon logo samar.
    Ikon itu juga muncul bila gambar gagal dimuat, karena gambarnya dihapus.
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
    ->class(['relative overflow-hidden', $tone === 'primary-deep' ? 'bg-primary-deep' : 'bg-primary'])
    ->style(["aspect-ratio: {$ratio}", "border-radius: {$radius}", "rotate: {$rotate}deg" => (float) $rotate !== 0.0]) }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $alt }}" @if ($lazy) loading="lazy" @endif @if ($priority) fetchpriority="high" @endif decoding="async" onerror="this.remove()"
            @class(['h-full w-full', $fit === 'contain' ? 'object-contain' : 'object-cover'])>
    @endif
    <svg aria-hidden="true" viewBox="0 0 384 478" fill="currentColor" fill-rule="evenodd" class="absolute inset-0 m-auto h-auto w-[18%] max-w-14 min-w-6 text-cream opacity-35 [img+&]:hidden">
        <path d="M192 0c44 96 192 226 192 434q0 22-2 43H2q-2-21-2-43C0 226 148 96 192 0ZM106 243a13 13 0 0 0-13 13v55a13 13 0 0 0 13 13h55a13 13 0 0 0 13-13v-55a13 13 0 0 0-13-13ZM223 243a13 13 0 0 0-13 13v55a13 13 0 0 0 13 13h55a13 13 0 0 0 13-13v-55a13 13 0 0 0-13-13ZM106 351a13 13 0 0 0-13 13v55a13 13 0 0 0 13 13h55a13 13 0 0 0 13-13v-55a13 13 0 0 0-13-13ZM223 351a13 13 0 0 0-13 13v55a13 13 0 0 0 13 13h55a13 13 0 0 0 13-13v-55a13 13 0 0 0-13-13Z" />
    </svg>
</div>
