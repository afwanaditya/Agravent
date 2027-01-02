{{--
    Kerangka semua halaman setelah login. "heading" mengganti judul yang tampil; kata di antara * ditulis
    serif miring kecuali "emphasis" false. "kicker" mengganti tanggal di atas judul. Slot "actions" tampil di kanan judul.
    "back" berisi [teks, url] tautan kembali di atas judul; "subtitle" satu baris di bawah judul.
--}}
@props(['title', 'heading' => null, 'emphasis' => true, 'kicker' => null, 'back' => null, 'subtitle' => null, 'actions' => null, 'scripts' => []])

@php
    $user = auth()->user();
    $badges = $user->hasRole('staf_dinas')
        ? ['verifikasi.index' => \App\Models\PermitApplication::whereIn('status_izin', \App\Models\PermitApplication::VERIFIABLE_STATUSES)->count()]
        : [];
@endphp

<x-layouts.base :title="$title" :scripts="$scripts" class="lg:flex">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-4 focus:z-50 focus:rounded-control focus:bg-white focus:px-4 focus:py-3">Langsung ke konten</a>

    <x-staff.sidebar :badges="$badges" />

    <div data-drawer-content class="min-w-0 flex-1 px-5 pt-5 pb-14 sm:px-8 lg:px-10 lg:pt-8">
        <header class="mb-8 flex flex-wrap items-start justify-between gap-x-6 gap-y-5">
            <x-staff.menu-button />
            <div class="min-w-0 max-lg:order-last max-lg:basis-full lg:flex-1">
                @if ($back)
                    <a href="{{ $back[1] }}" class="focus-ring -mt-2.5 mb-1 inline-flex min-h-11 items-center gap-2 rounded-lg font-semibold text-primary underline decoration-2 underline-offset-4 hover:text-ink">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4"><path d="m15 5-7 7 7 7" /></svg>
                        {{ $back[0] }}
                    </a>
                @endif
                <p class="mb-2 text-[15px] text-body">{{ $kicker ?? now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') }}</p>
                <x-title :text="$heading ?? $title" :emphasis="$emphasis" class="wrap-anywhere" />
                @if ($subtitle)
                    <p class="mt-3 text-[17px] wrap-anywhere text-body">{{ $subtitle }}</p>
                @endif
            </div>
            @if ($actions)
                <div class="flex flex-wrap items-center gap-2 max-lg:order-last max-lg:basis-full">{{ $actions }}</div>
            @endif
            <div class="ml-auto flex items-center gap-3">
                @if ($user->hasRole(...\App\Models\Notification::ROLES))
                    <x-notification-bell :count="$user->inboxNotifications()->unread()->count()" />
                @endif
                <span aria-hidden="true" class="flex size-12 items-center justify-center rounded-full bg-primary font-semibold text-white">{{ $user->initials() }}</span>
            </div>
        </header>

        <main id="konten" tabindex="-1" class="outline-none">
            <x-flash-message />
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
