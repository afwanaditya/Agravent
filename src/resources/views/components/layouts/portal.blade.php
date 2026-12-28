@props(['title'])

<x-layouts.base :title="$title" :scripts="['resources/js/portal.js']" class="flex flex-col">
    {{-- Judul disembunyikan sebelum animasi agar tidak berkedip, dan ditampilkan lagi jika portal.js gagal atau lambat dimuat. --}}
    <x-slot:head>
        <script>
            if (window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
                document.documentElement.classList.add('animasi-hero');
                setTimeout(() => document.documentElement.classList.remove('animasi-hero'), 2000);
            }
        </script>
    </x-slot:head>

    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-3 focus:z-10 focus:rounded-md focus:bg-white focus:px-4 focus:py-2">Langsung ke konten</a>

    <header class="bg-teal-950 text-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('beranda') }}" class="text-lg font-semibold">Agravent</a>
            <div class="flex items-center gap-2 sm:gap-4">
                <a href="{{ route('portal.search') }}" @if (request()->routeIs('portal.search')) aria-current="page" @endif class="flex min-h-11 items-center rounded-md px-3 text-sm font-medium hover:bg-teal-900 focus-visible:outline-2 focus-visible:outline-white">Cari event</a>
                <a href="{{ route('portal.panduan.index') }}" @if (request()->routeIs('portal.panduan.*')) aria-current="page" @endif class="flex min-h-11 items-center rounded-md px-3 text-sm font-medium hover:bg-teal-900 focus-visible:outline-2 focus-visible:outline-white">Panduan</a>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                    class="rounded-md bg-white px-4 py-2.5 text-sm font-medium text-teal-950 hover:bg-teal-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">{{ auth()->check() ? 'Dashboard' : 'Masuk' }}</a>
            </div>
        </div>
    </header>

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-stone-200 bg-white">
        <p class="mx-auto max-w-6xl px-4 py-6 text-sm text-stone-600 sm:px-6">Agravent, informasi event dari Dinas Pariwisata Yogyakarta.</p>
    </footer>
</x-layouts.base>
