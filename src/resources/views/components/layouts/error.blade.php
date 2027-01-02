{{--
    Halaman error. Sengaja tidak membaca sesi atau database, agar tetap tampil saat keduanya bermasalah.
    Slot berisi kalimat penjelasan; slot "action" mengganti tombol bawaan.
--}}
@props(['code', 'title', 'action' => null])

<x-layouts.base :title="$title" class="flex flex-col">
    <header class="mx-auto w-full max-w-7xl px-5 py-4 sm:px-8">
        <a href="{{ route('beranda') }}" class="focus-ring inline-flex min-h-11 items-center rounded-lg">
            <img src="{{ asset('logo-agravent.png') }}" alt="Agravent, ke beranda" width="2358" height="580" class="h-9 w-auto">
        </a>
    </header>
    <main class="mx-auto flex w-full max-w-7xl flex-1 flex-col items-start justify-center px-5 pt-4 pb-16 sm:px-8">
        <p class="font-serif text-[clamp(11rem,38vw,26rem)] leading-[0.8] tracking-[-0.05em] text-primary italic"><span class="sr-only">Error </span>{{ $code }}</p>
        <h1 class="mt-10 text-4xl leading-none font-bold tracking-[-0.045em] sm:text-6xl">{{ $title }}</h1>
        <p class="mt-4 max-w-xl text-lg text-body">{{ $slot }}</p>
        <div class="mt-8">{{ $action ?? '' }}@unless ($action)<x-button :href="route('beranda')">Kembali ke beranda</x-button>@endunless</div>
    </main>
</x-layouts.base>
