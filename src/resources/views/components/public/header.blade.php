{{-- "active" diisi beranda, kalender, atau panduan; bila kosong mengikuti route yang dibuka. --}}
@props(['active' => null])

@php
    $active ??= match (true) {
        request()->routeIs('beranda') => 'beranda',
        request()->routeIs('portal.search', 'portal.event') => 'kalender',
        request()->routeIs('portal.panduan.*') => 'panduan',
        default => null,
    };
    $menu = [
        'beranda' => ['label' => 'Beranda', 'url' => route('beranda')],
        'kalender' => ['label' => 'Kalender lengkap', 'url' => route('portal.search')],
        'panduan' => ['label' => 'Panduan', 'url' => route('portal.panduan.index')],
    ];
@endphp

<header {{ $attributes->class('bg-cream text-ink') }}>
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-8 gap-y-2 px-5 py-4 sm:px-8">
        <a href="{{ route('beranda') }}" class="focus-ring flex min-h-11 items-center rounded-lg">
            <img src="{{ asset('logo-agravent.png') }}" alt="Agravent, ke beranda" width="2358" height="580" class="h-9 w-auto">
        </a>
        <nav aria-label="Menu utama" class="order-last flex w-full flex-wrap gap-x-6 md:order-none md:ml-auto md:w-auto md:gap-x-8">
            @foreach ($menu as $name => $item)
                <a href="{{ $item['url'] }}" @if ($name === $active) aria-current="page" @endif
                    @class([
                        'focus-ring flex min-h-11 items-center rounded-sm font-medium whitespace-nowrap underline-offset-8 hover:underline',
                        'underline decoration-accent decoration-[3px]' => $name === $active,
                    ])>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <x-button :href="auth()->check() ? route('dashboard') : route('login')">{{ auth()->check() ? 'Dashboard' : 'Masuk' }}</x-button>
    </div>
</header>
