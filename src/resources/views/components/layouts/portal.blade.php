{{-- Slot "credit" tampil di footer, misalnya untuk kredit foto. --}}
@props(['title', 'credit' => null])

<x-layouts.base :title="$title" :scripts="['resources/js/portal.js']" class="flex flex-col">
    <x-slot:head><x-initial-animation-state /></x-slot:head>

    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-4 focus:z-20 focus:rounded-control focus:bg-white focus:px-4 focus:py-3">Langsung ke konten</a>

    <x-public.ticker />
    <x-public.header />

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    <x-public.footer>{{ $credit }}</x-public.footer>
</x-layouts.base>
