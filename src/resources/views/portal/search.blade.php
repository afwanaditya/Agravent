@php
    $panelFilterCount = count(array_diff_key($filters, ['q' => true]));
    $searchUrl = fn (array $query = []) => route('portal.search', $query);
@endphp

<x-layouts.portal title="Cari Event">
    <form method="GET" action="{{ $searchUrl() }}" role="search" data-form-pencarian>
        <div class="bg-teal-950 text-white">
            <div class="mx-auto max-w-6xl px-4 pt-6 pb-6 sm:px-6 sm:pt-10 sm:pb-8">
                <h1 data-animasi-hero class="text-4xl font-semibold tracking-tight sm:text-5xl">Cari event</h1>
                <div data-animasi-hero class="mt-5 max-w-3xl"><x-keyword-search :value="$filters['q'] ?? null" /></div>
            </div>
        </div>

        <div class="border-b border-stone-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-4 sm:px-6 sm:py-5">
                <input type="checkbox" id="tampilkan-filter" class="peer sr-only sm:hidden">
                <label for="tampilkan-filter" class="flex min-h-11 cursor-pointer items-center justify-center rounded-md border border-stone-300 font-medium peer-checked:bg-stone-100 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-teal-800 sm:hidden">
                    Filter{{ $panelFilterCount > 0 ? " ({$panelFilterCount} aktif)" : '' }}
                </label>
                <div class="mt-4 hidden grid-cols-2 gap-4 peer-checked:grid sm:mt-0 sm:grid sm:grid-cols-3 lg:grid-cols-[1fr_1fr_1fr_1fr_1fr_auto] lg:items-end">
                    <x-form-input name="dari" label="Dari tanggal" type="date" :value="$filters['dari'] ?? null" :required="false" />
                    <x-form-input name="sampai" label="Sampai tanggal" type="date" :value="$filters['sampai'] ?? null" :required="false" />
                    <div class="col-span-2 sm:col-span-1"><x-form-select name="kategori" label="Kategori" :options="$categoryOptions" :selected="$filters['kategori'] ?? null" placeholder="Semua kategori" :required="false" /></div>
                    <div class="col-span-2 sm:col-span-1"><x-form-select name="lokasi" label="Lokasi" :options="$locationOptions" :selected="$filters['lokasi'] ?? null" placeholder="Semua lokasi" :required="false" /></div>
                    <div class="col-span-2 sm:col-span-1"><x-form-select name="kecamatan" label="Kecamatan" :options="$districtOptions" :selected="$filters['kecamatan'] ?? null" placeholder="Semua kecamatan" :required="false" /></div>
                    <x-primary-button class="col-span-2 self-end sm:col-span-1">Terapkan</x-primary-button>
                </div>
            </div>
        </div>
    </form>

    <section aria-labelledby="hasil" class="mx-auto max-w-6xl px-4 pt-8 pb-16 sm:px-6">
        <h2 id="hasil" class="text-2xl font-semibold">{{ $events->total() === 0 ? 'Tidak ada event yang cocok' : number_format($events->total(), 0, ',', '.').' event ditemukan' }}</h2>

        @if ($filters)
            <ul aria-label="Filter aktif" class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                @foreach ($filterLabels as $name => $label)
                    <li class="max-w-full">
                        <a href="{{ $searchUrl(array_diff_key($filters, [$name => true])) }}" aria-label="Hapus filter {{ $label }}"
                            class="flex min-h-9 items-center gap-2 rounded-md bg-teal-100 px-3 py-1.5 font-medium text-teal-950 hover:bg-teal-200"><span class="min-w-0 wrap-break-word">{{ $label }}</span><span aria-hidden="true">×</span></a>
                    </li>
                @endforeach
                <li><a href="{{ $searchUrl() }}" class="flex min-h-9 items-center rounded-md border border-stone-300 bg-white px-3 font-medium hover:bg-stone-100">Reset filter</a></li>
            </ul>
        @endif

        @if ($events->isEmpty())
            <p class="mt-5 max-w-prose text-stone-700">{{ $filters ? 'Coba kata kunci lain, perlebar rentang tanggal, atau hapus salah satu filter di atas.' : 'Belum ada event yang dipublikasikan.' }}</p>
        @else
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 sm:gap-6 lg:grid-cols-3">
                @foreach ($events as $event)
                    <x-public-event-card :event="$event" />
                @endforeach
            </ul>
            <div class="mt-8"><x-pagination :paginator="$events" /></div>
        @endif
    </section>
</x-layouts.portal>
