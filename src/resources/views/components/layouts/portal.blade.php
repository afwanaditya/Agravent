{{-- "version" 2 memakai ticker, header, dan footer desain baru; slot "credit" tampil di footer-nya. --}}
@props(['title', 'version' => 1, 'credit' => null])

@php
    $menu = [
        ['label' => 'Kalender', 'url' => route('beranda').'#kalender', 'active' => request()->routeIs('beranda')],
        ['label' => 'Akan datang', 'url' => route('beranda').'#akan-datang', 'active' => false],
        ['label' => 'Panduan', 'url' => route('portal.panduan.index'), 'active' => request()->routeIs('portal.panduan.*')],
    ];
@endphp

<x-layouts.base :title="$title" :scripts="['resources/js/portal.js']" class="flex flex-col">
    <x-slot:head><x-initial-animation-state /></x-slot:head>

    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-4 focus:z-20 focus:rounded-control focus:bg-white focus:px-4 focus:py-3">Langsung ke konten</a>

    @if ($version === 2)
        <x-public.ticker />
        <x-public.header />
    @else
        <header class="bg-ink text-white">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-8 px-5 py-3 sm:px-8 md:py-4">
                <a href="{{ route('beranda') }}" class="flex min-h-11 items-center text-xl font-bold tracking-[-0.03em]">Agravent</a>
                <nav aria-label="Menu utama" class="order-last -mx-3 flex w-full md:order-none md:mx-0 md:ml-auto md:w-auto md:gap-2">
                    @foreach ($menu as $item)
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                            @class(['flex min-h-11 items-center px-3 text-sm font-medium whitespace-nowrap underline-offset-8 hover:underline', 'underline decoration-accent decoration-2' => $item['active']])>{{ $item['label'] }}</a>
                    @endforeach
                </nav>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                    class="flex min-h-11 items-center rounded-full bg-cream px-6 text-sm font-semibold text-ink transition-colors hover:bg-white">{{ auth()->check() ? 'Dashboard' : 'Masuk' }}</a>
            </div>
        </header>
    @endif

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    @if ($version === 2)
        <x-public.footer>{{ $credit }}</x-public.footer>
    @else
        <footer class="bg-ink text-white">
            <div class="mx-auto flex max-w-7xl flex-wrap items-end justify-between gap-x-10 gap-y-4 px-5 py-10 sm:px-8">
                <div>
                    <p class="text-lg font-semibold tracking-[-0.02em]">Dinas Pariwisata Kota Yogyakarta</p>
                    {{-- KLAIM IZIN (sementara netral sampai data izin lengkap). Teks asli: "Data event bersumber dari izin yang telah disetujui Dinas." --}}
                    <p class="mt-1 text-sm text-white/80">Kalender event resmi, dikelola langsung oleh Dinas.</p>
                </div>
                <p class="text-xs text-white/70">Foto: Albertus Gilang Drigantoro Saputro / Unsplash</p>
            </div>
        </footer>
    @endif
</x-layouts.base>
