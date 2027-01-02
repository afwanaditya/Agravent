@php
    $monthName = $month->locale('id')->translatedFormat('F');
    $searchUrl = fn (array $query, ?\Carbon\CarbonImmutable $target) => route('portal.search', array_filter([...$query, 'bulan' => $target?->format('Y-m')], filled(...)));
    $shownMonth = $showsCalendar ? $month : null;
    $thisMonth = \Carbon\CarbonImmutable::parse(substr($today, 0, 7).'-01');
    $otherFilterCount = count(array_diff_key($filters, ['q' => true, 'kategori' => true]));
    $container = 'mx-auto max-w-7xl px-5 sm:px-8';
    $sectionTitle = 'text-[clamp(3.25rem,9vw,8rem)] leading-[0.88] tracking-[-0.05em]';
    [$pastEvents, $upcomingEvents] = $events->getCollection()->partition(fn ($event): bool => $event->isCompleted());
@endphp

<x-layouts.portal :title="$showsCalendar ? 'Kalender Lengkap '.$monthName.' '.$month->year : 'Cari Event'" :version="2">
    <div class="{{ $container }} pt-8 sm:pt-12">
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-8">
            <x-title variant="public" :text="$showsCalendar ? [$monthName, '*'.$month->year.'*'] : ['Semua', '*event*']" size="text-[clamp(64px,11vw,150px)] leading-[0.86] tracking-[-0.055em]" />
            @if ($showsCalendar)
                <x-public.month-nav size="size-[60px]"
                    :previous="$searchUrl($filters, $month->subMonth())"
                    :current="$searchUrl($filters, $filters ? $thisMonth : null)"
                    :next="$searchUrl($filters, $month->addMonth())" />
            @else
                <x-button variant="secondary" :href="$searchUrl($filters, $thisMonth)" class="min-h-12">Tampilkan kalender</x-button>
            @endif
        </div>

        <form method="GET" action="{{ route('portal.search') }}" role="search" data-form-pencarian class="mt-10">
            @isset ($filters['kategori'])
                <input type="hidden" name="kategori" value="{{ $filters['kategori'] }}">
            @endisset
            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-5 lg:flex-nowrap">
                <x-public.category-pills :options="$categoryOptions" :selected="$filters['kategori'] ?? null"
                    :url="fn ($id) => $searchUrl([...$filters, 'kategori' => $id], $id === '' && array_diff_key($filters, ['kategori' => true]) === [] ? $requestedMonth : $shownMonth)" />
                <x-public.search-field :value="$filters['q'] ?? null" button="accent" class="w-full shrink-0 lg:w-80" />
            </div>
            <details class="group mt-4" @if ($otherFilterCount > 0) open @endif>
                <summary class="focus-ring inline-flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-full border-2 border-ink px-5 text-sm font-semibold transition-colors hover:bg-white [&::-webkit-details-marker]:hidden">
                    Filter lainnya{{ $otherFilterCount > 0 ? " ({$otherFilterCount})" : '' }}
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4 transition-transform group-open:rotate-180"><path d="m5 9 7 7 7-7" /></svg>
                </summary>
                <div class="mt-4 grid gap-4 rounded-3xl border-2 border-ink bg-white p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-[1fr_1fr_1fr_1fr_auto] lg:items-end">
                    <x-form-input name="dari" label="Dari tanggal" type="date" :value="$filters['dari'] ?? null" :required="false" />
                    <x-form-input name="sampai" label="Sampai tanggal" type="date" :value="$filters['sampai'] ?? null" :required="false" />
                    <x-form-select name="lokasi" label="Lokasi" :options="$locationOptions" :selected="$filters['lokasi'] ?? null" placeholder="Semua lokasi" :required="false" />
                    <x-form-select name="kecamatan" label="Kecamatan" :options="$districtOptions" :selected="$filters['kecamatan'] ?? null" placeholder="Semua kecamatan" :required="false" />
                    <x-button class="sm:col-span-2 lg:col-span-1">Terapkan</x-button>
                </div>
            </details>
        </form>

        @if ($filters)
            <ul aria-label="Filter aktif" class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                @foreach ($filterLabels as $name => $label)
                    <li class="max-w-full">
                        <a href="{{ $searchUrl(array_diff_key($filters, [$name => true]), $requestedMonth) }}" aria-label="Hapus filter {{ $label }}"
                            class="focus-ring flex min-h-11 items-center gap-2 rounded-full bg-success-soft px-4 py-1.5 font-medium text-primary hover:bg-white"><span class="min-w-0 wrap-break-word">{{ $label }}</span><span aria-hidden="true">×</span></a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($showsCalendar)
        <section id="kalender" aria-label="Kalender bulanan" class="{{ $container }} scroll-mt-6 pt-8">
            <x-public.calendar :month="$month" :weeks="$weeks" :today="$today" />
        </section>
    @endif

    <section aria-labelledby="daftar-event" class="{{ $container }} pt-16 pb-20 sm:pt-24 sm:pb-28">
        @if ($events->isEmpty())
            <div class="rounded-3xl border-2 border-ink bg-white p-7 sm:p-10">
                <h2 id="daftar-event" class="text-3xl leading-tight font-semibold tracking-[-0.03em] sm:text-4xl">{{ $filters ? 'Tidak ada event yang cocok' : 'Belum ada event' }}</h2>
                <p class="mt-3 max-w-prose text-body">{{ $filters ? 'Coba kata kunci lain, perlebar rentang tanggal, atau hapus filter.' : 'Belum ada event yang dipublikasikan.' }}</p>
                @if ($filters)
                    <x-button :href="$searchUrl([], $requestedMonth)" class="mt-6">Hapus filter</x-button>
                @endif
            </div>
        @else
            <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-3">
                <x-title id="daftar-event" as="h2" variant="public" :text="$upcomingEvents->isNotEmpty() ? 'Akan *datang*' : 'Sudah *selesai*'" :size="$sectionTitle" />
                <p class="flex flex-wrap items-center gap-x-4 text-sm text-body">
                    {{ number_format($events->total(), 0, ',', '.') }} event ditemukan
                    @if ($filters)
                        <a href="{{ $searchUrl([], $requestedMonth) }}" class="focus-ring inline-flex min-h-11 items-center rounded-sm font-semibold text-primary underline underline-offset-4">Hapus filter</a>
                    @endif
                </p>
            </div>
            @if ($upcomingEvents->isNotEmpty())
                <ul class="mt-8 border-t-2 border-ink">
                    @foreach ($upcomingEvents as $event)
                        <x-public.event-row :event="$event" />
                    @endforeach
                </ul>
            @endif
            @if ($pastEvents->isNotEmpty())
                @if ($upcomingEvents->isNotEmpty())
                    <h3 class="mt-14 text-3xl font-semibold tracking-[-0.03em]">Sudah selesai</h3>
                @endif
                <ul class="mt-6 border-t-2 border-ink">
                    @foreach ($pastEvents as $event)
                        <x-public.event-row :event="$event" />
                    @endforeach
                </ul>
            @endif
            <div class="mt-8"><x-pagination :paginator="$events" /></div>
        @endif
    </section>
</x-layouts.portal>
