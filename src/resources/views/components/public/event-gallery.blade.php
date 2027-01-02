{{--
    "photos" berisi array ['src' => ..., 'alt' => ...]. Foto pertama tampil utuh dengan rasio 4:5;
    sampai tiga foto berikutnya tampil sebagai kotak kecil. Slot untuk stiker di pojok kanan atas.
--}}
@props(['photos'])

@php
    $photos = collect($photos)->values();
    $extraPhotos = $photos->slice(1, 3);
@endphp

<div {{ $attributes }}>
    <div class="relative">
        <div data-animasi="tirai">
            <x-photo :src="$photos[0]['src'] ?? null" :alt="$photos[0]['alt'] ?? ''" ratio="4/5" tone="primary-deep" fit="contain" :lazy="false" />
        </div>
        @if ($slot->isNotEmpty())
            <div data-animasi="hero" class="absolute -top-6 -right-2 sm:-top-8 sm:-right-6">{{ $slot }}</div>
        @endif
    </div>
    @if ($extraPhotos->isNotEmpty())
        <ul class="mt-4 grid grid-cols-3 gap-4">
            @foreach ($extraPhotos as $photo)
                <li><x-photo :src="$photo['src']" :alt="$photo['alt']" ratio="1/1" radius="16px" /></li>
            @endforeach
        </ul>
    @endif
</div>
