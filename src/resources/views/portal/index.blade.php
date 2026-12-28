@php
    $monthLabel = $month->locale('id')->translatedFormat('F Y');
    $monthUrl = fn (\Carbon\CarbonImmutable $target) => route('beranda', ['bulan' => $target->format('Y-m')]).'#kalender';
    $listTitle = $isCurrentMonth ? 'Akan datang' : "Event {$monthLabel}";
@endphp

<x-layouts.portal title="Kalender Event {{ $monthLabel }}">
    <div class="relative overflow-hidden bg-ink text-white">
        <img src="{{ asset('candi.jpg') }}" alt="" width="4896" height="3264" fetchpriority="high" data-animasi="foto" class="absolute inset-0 h-full w-full object-cover object-[70%_40%]">
        <div aria-hidden="true" class="absolute inset-0 bg-ink/78"></div>

        <div @class(['relative mx-auto max-w-7xl px-5 pt-14 sm:px-8 sm:pt-24', 'pb-32 sm:pb-40' => $featuredEvents->isNotEmpty(), 'pb-14 sm:pb-24' => $featuredEvents->isEmpty()])>
            <p data-animasi="hero" class="text-sm font-semibold tracking-[0.06em] text-accent uppercase">Kalender resmi Dinas Pariwisata Kota Yogyakarta</p>
            <h1 data-animasi="hero" class="mt-5 max-w-[12ch] text-[clamp(2.75rem,7vw,5.75rem)] leading-[0.98] font-bold tracking-[-0.04em] sm:max-w-[15ch]">Semua event Jogja, dalam satu kalender.</h1>
            <p data-animasi="hero" class="mt-6 max-w-xl text-lg leading-relaxed text-white/90">Pameran, karnaval, festival, dan pasar kuliner yang izinnya sudah disetujui Dinas. Tanpa perlu daftar akun.</p>
            <form method="GET" action="{{ route('portal.search') }}" role="search" data-form-pencarian data-animasi="hero" class="mt-8 max-w-3xl">
                <x-keyword-search :category-options="$categoryOptions" />
                <a href="{{ route('portal.search') }}" class="mt-2 inline-flex min-h-11 items-center text-sm font-medium underline underline-offset-4 hover:decoration-2">Filter tanggal, kategori, dan lokasi</a>
            </form>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-5 pb-20 sm:px-8">
        @if ($featuredEvents->isNotEmpty())
            <section aria-labelledby="sorotan" class="relative -mt-20 sm:-mt-24">
                <h2 id="sorotan" class="sr-only">Event sorotan</h2>
                <ul class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($featuredEvents as $event)
                        <x-public-event-card :event="$event" animation="sorotan" />
                    @endforeach
                </ul>
            </section>
        @endif

        <section id="kalender" aria-labelledby="judul-kalender" class="mt-12 scroll-mt-6 rounded-[1.5rem] bg-white p-4 sm:mt-16 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 id="judul-kalender" class="text-3xl font-bold tracking-[-0.04em] sm:text-5xl">{{ $monthLabel }}</h2>
                <nav aria-label="Navigasi bulan" class="flex items-center gap-2">
                    <a href="{{ $monthUrl($month->subMonth()) }}" rel="prev" aria-label="Bulan sebelumnya" class="flex size-11 items-center justify-center rounded-full border border-field transition-colors hover:bg-cream">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="m15 5-7 7 7 7" /></svg>
                    </a>
                    <a href="{{ route('beranda') }}#kalender" class="flex min-h-11 items-center rounded-full border border-field px-5 text-sm font-semibold whitespace-nowrap transition-colors hover:bg-cream">Bulan ini</a>
                    <a href="{{ $monthUrl($month->addMonth()) }}" rel="next" aria-label="Bulan berikutnya" class="flex size-11 items-center justify-center rounded-full bg-primary text-white transition-colors hover:bg-ink">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="m9 5 7 7-7 7" /></svg>
                    </a>
                </nav>
            </div>

            <div role="region" aria-label="Kalender {{ $monthLabel }}" tabindex="0" class="mt-6 overflow-x-auto pb-2">
                <div class="min-w-[46rem]">
                    <div class="grid grid-cols-7 gap-x-1.5 pb-2 text-sm font-medium text-muted">
                        @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $dayName)
                            <div class="px-2.5">{{ $dayName }}</div>
                        @endforeach
                    </div>

                    @foreach ($weeks as $week)
                        <div class="relative mb-1.5">
                            <div aria-hidden="true" class="absolute inset-0 grid grid-cols-7 gap-x-1.5">
                                @foreach ($week['days'] as $day)
                                    <div @class([
                                        'rounded-xl',
                                        'bg-success-soft' => $day->toDateString() === $today,
                                        'bg-cell' => $day->toDateString() !== $today && $day->isSameMonth($month),
                                    ])></div>
                                @endforeach
                            </div>
                            <div class="relative grid min-h-28 grid-flow-dense auto-rows-min grid-cols-7 gap-x-1.5 gap-y-1 pb-2">
                                @foreach ($week['days'] as $day)
                                    <div class="row-start-1 px-2.5 pt-2" style="grid-column: {{ $loop->iteration }}">
                                        <time datetime="{{ $day->toDateString() }}" @if ($day->toDateString() === $today) aria-current="date" @endif
                                            @class([
                                                'text-sm tabular-nums',
                                                'font-bold text-primary' => $day->toDateString() === $today,
                                                'text-muted' => $day->toDateString() !== $today && ! $day->isSameMonth($month),
                                                'font-medium' => $day->toDateString() !== $today && $day->isSameMonth($month),
                                            ])>{{ $day->day }}</time>
                                    </div>
                                @endforeach
                                @foreach ($week['bars'] as $bar)
                                    <a href="{{ route('portal.event', $bar['event']) }}" title="{{ $bar['event']->nama_event }}" data-animasi="bar" style="grid-column: {{ $bar['column'] }} / span {{ $bar['span'] }}"
                                        @class([
                                            'mx-1 min-w-0 truncate rounded-lg px-2.5 py-1.5 text-sm font-medium hover:underline focus-visible:-outline-offset-2',
                                            'bg-danger-soft text-danger-ink line-through' => $bar['event']->isCancelled(),
                                            'bg-accent text-ink' => $bar['event']->hasChangedSchedule(),
                                            'bg-primary text-white' => ! $bar['event']->isCancelled() && ! $bar['event']->hasChangedSchedule(),
                                        ])>{{ $bar['event']->nama_event }}@if ($bar['event']->isCancelled())<span class="sr-only"> (Dibatalkan)</span>@elseif ($bar['event']->hasChangedSchedule())<span class="sr-only"> (Jadwal Berubah)</span>@endif</a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <ul aria-label="Keterangan warna" class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-muted">
                <li class="flex items-center gap-2"><span aria-hidden="true" class="h-3 w-6 rounded-full bg-primary"></span>Terjadwal</li>
                <li class="flex items-center gap-2"><span aria-hidden="true" class="h-3 w-6 rounded-full bg-accent"></span>Jadwal berubah</li>
                <li class="flex items-center gap-2"><span aria-hidden="true" class="h-3 w-6 rounded-full border border-danger bg-danger-soft"></span>Dibatalkan</li>
            </ul>
        </section>

        <section id="akan-datang" aria-labelledby="daftar-event" class="mt-16 scroll-mt-6 sm:mt-24">
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
                <h2 id="daftar-event" class="text-3xl font-bold tracking-[-0.04em] sm:text-5xl">{{ $listTitle }}</h2>
                <a href="{{ route('portal.search') }}" class="inline-flex min-h-11 items-center font-semibold text-primary underline-offset-4 hover:underline">Lihat semua event</a>
            </div>

            @if ($listedEvents->isEmpty())
                <div class="mt-6 rounded-card bg-white p-6 sm:p-8">
                    <p>{{ $isCurrentMonth ? 'Belum ada event yang akan datang.' : 'Belum ada event pada bulan ini.' }}</p>
                    @if ($nextEvent)
                        <x-primary-button :href="$monthUrl($nextEvent->tanggal_mulai->toImmutable())" class="mt-5">Lihat event {{ $nextEvent->tanggal_mulai->locale('id')->translatedFormat('F Y') }}</x-primary-button>
                    @endif
                </div>
            @else
                <ul class="mt-6 border-t border-field">
                    @foreach ($listedEvents as $event)
                        <x-public-event-row :event="$event" />
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.portal>
