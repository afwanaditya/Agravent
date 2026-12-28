@php
    $panelFilterCount = count(array_diff_key($filters, ['q' => true]));
    $searchUrl = fn (array $query = []) => route('portal.search', $query);
@endphp

<x-layouts.portal title="Cari Event">
    <form method="GET" action="{{ $searchUrl() }}" role="search" data-form-pencarian>
        <div class="bg-ink text-white">
            <div class="mx-auto max-w-7xl px-5 pt-8 pb-10 sm:px-8 sm:pt-14 sm:pb-14">
                <h1 data-animasi="hero" class="text-4xl font-bold tracking-[-0.04em] sm:text-6xl">Cari event</h1>
                <div data-animasi="hero" class="mt-6 max-w-3xl"><x-keyword-search :value="$filters['q'] ?? null" /></div>
            </div>
        </div>

        <div class="bg-white">
            <div class="mx-auto max-w-7xl px-5 py-5 sm:px-8 sm:py-6">
                <input type="checkbox" id="tampilkan-filter" class="peer sr-only sm:hidden">
                <label for="tampilkan-filter" class="flex min-h-11 cursor-pointer items-center justify-center rounded-control border border-field font-semibold peer-checked:bg-cream peer-focus-visible:outline-3 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent sm:hidden">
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

    <section aria-labelledby="hasil" class="mx-auto max-w-7xl px-5 pt-10 pb-20 sm:px-8">
        <h2 id="hasil" class="text-3xl font-bold tracking-[-0.03em]">{{ $events->total() === 0 ? 'Tidak ada event yang cocok' : number_format($events->total(), 0, ',', '.').' event ditemukan' }}</h2>

        @if ($filters)
            <ul aria-label="Filter aktif" class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                @foreach ($filterLabels as $name => $label)
                    <li class="max-w-full">
                        <a href="{{ $searchUrl(array_diff_key($filters, [$name => true])) }}" aria-label="Hapus filter {{ $label }}"
                            class="flex min-h-11 items-center gap-2 rounded-full bg-success-soft px-4 py-1.5 font-medium text-primary hover:bg-white"><span class="min-w-0 wrap-break-word">{{ $label }}</span><span aria-hidden="true">×</span></a>
                    </li>
                @endforeach
                <li><a href="{{ $searchUrl() }}" class="flex min-h-11 items-center rounded-full border border-field bg-white px-4 font-medium hover:bg-cream">Reset filter</a></li>
            </ul>
        @endif

        @if ($events->isEmpty())
            <p class="mt-5 max-w-prose text-muted">{{ $filters ? 'Coba kata kunci lain, perlebar rentang tanggal, atau hapus salah satu filter di atas.' : 'Belum ada event yang dipublikasikan.' }}</p>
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
