@php
    // Yang gagal adalah pengiriman formulir, jadi yang dimuat ulang adalah halaman asalnya.
    $referer = (string) request()->headers->get('referer');
    $previousUrl = Str::startsWith($referer, url('/').'/') ? $referer : route('beranda');
@endphp

<x-layouts.error code="409" title="Data ini sudah diproses orang lain">
    Muat ulang halaman untuk melihat keadaan terbarunya.
    <x-slot:action><x-button :href="$previousUrl">Muat ulang halaman</x-button></x-slot:action>
</x-layouts.error>
