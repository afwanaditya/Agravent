@php
    $monthLabel = $month->locale('id')->translatedFormat('F Y');
    $monthUrl = fn (\Carbon\CarbonImmutable $target) => route('beranda', ['bulan' => $target->format('Y-m')]);
    $navigationClasses = 'flex min-h-11 items-center rounded-md border border-teal-700 px-4 text-sm font-medium hover:bg-teal-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';
@endphp

<x-layouts.portal title="Kalender Event {{ $monthLabel }}">
    <div class="bg-teal-950 pb-24 text-white">
        <div class="mx-auto max-w-6xl px-4 pt-6 sm:px-6 sm:pt-10">
            <p data-animasi-hero class="text-teal-100">Kalender event Yogyakarta</p>
            <div class="mt-1 flex flex-wrap items-end justify-between gap-x-6 gap-y-5">
                <h1 data-animasi-hero class="text-4xl font-semibold tracking-tight sm:text-6xl">{{ $monthLabel }}</h1>
                <nav data-animasi-hero aria-label="Navigasi bulan" class="flex w-full gap-2 sm:w-auto [&>a]:flex-1 [&>a]:justify-center">
                    <a href="{{ $monthUrl($month->subMonth()) }}" rel="prev" aria-label="Bulan sebelumnya" class="{{ $navigationClasses }}">{{ $month->subMonth()->locale('id')->translatedFormat('M') }}</a>
                    <a href="{{ route('beranda') }}" class="{{ $navigationClasses }} whitespace-nowrap">Bulan ini</a>
                    <a href="{{ $monthUrl($month->addMonth()) }}" rel="next" aria-label="Bulan berikutnya" class="{{ $navigationClasses }}">{{ $month->addMonth()->locale('id')->translatedFormat('M') }}</a>
                </nav>
            </div>
            <form method="GET" action="{{ route('portal.search') }}" role="search" data-form-pencarian data-animasi-hero class="mt-5 max-w-3xl">
                <x-keyword-search />
                <a href="{{ route('portal.search') }}" class="mt-1 inline-flex min-h-11 items-center text-sm font-medium text-teal-100 hover:underline">Filter tanggal, kategori, dan lokasi</a>
            </form>
        </div>
    </div>

    <div class="mx-auto -mt-16 max-w-6xl px-4 pb-16 sm:px-6">
        <section aria-label="Kalender {{ $monthLabel }}" class="overflow-hidden rounded-lg border border-stone-200 bg-white">
            <div class="grid grid-cols-7 border-b border-stone-200 text-center text-xs font-medium text-stone-600 sm:text-left sm:text-sm">
                @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $dayName)
                    <div class="py-2.5 sm:px-2"><span class="sm:hidden" aria-hidden="true">{{ Str::substr($dayName, 0, 3) }}</span><span class="sr-only sm:not-sr-only">{{ $dayName }}</span></div>
                @endforeach
            </div>

            @foreach ($weeks as $week)
                <div class="relative border-b border-stone-200 last:border-b-0">
                    <div aria-hidden="true" class="absolute inset-0 grid grid-cols-7 divide-x divide-stone-100">
                        @foreach ($week['days'] as $day)
                            <div @class(['bg-stone-50' => ! $day->isSameMonth($month)])></div>
                        @endforeach
                    </div>
                    <div class="relative grid min-h-16 grid-flow-dense auto-rows-min grid-cols-7 gap-y-1 pb-2 sm:min-h-24">
                        @foreach ($week['days'] as $day)
                            <div class="row-start-1 pt-1.5 text-center sm:px-1.5 sm:text-left" style="grid-column: {{ $loop->iteration }}">
                                <time datetime="{{ $day->toDateString() }}" @if ($day->toDateString() === $today) aria-current="date" @endif
                                    @class([
                                        'inline-block min-w-7 rounded px-1 py-0.5 text-center text-sm tabular-nums',
                                        'bg-teal-800 font-semibold text-white' => $day->toDateString() === $today,
                                        'text-stone-500' => $day->toDateString() !== $today && ! $day->isSameMonth($month),
                                    ])>{{ $day->day }}</time>
                            </div>
                        @endforeach
                        @foreach ($week['bars'] as $bar)
                            <a href="{{ route('portal.event', $bar['event']) }}" title="{{ $bar['event']->nama_event }}" style="grid-column: {{ $bar['column'] }} / span {{ $bar['span'] }}"
                                @class([
                                    'mx-0.5 min-w-0 truncate rounded px-1.5 py-1 text-xs font-medium hover:underline focus-visible:outline-2 focus-visible:outline-teal-950 sm:mx-1 sm:px-2 sm:text-sm',
                                    'bg-red-100 text-red-900 line-through' => $bar['event']->isCancelled(),
                                    'bg-amber-200 text-amber-950' => $bar['event']->hasChangedSchedule(),
                                    'bg-teal-800 text-white' => ! $bar['event']->isCancelled() && ! $bar['event']->hasChangedSchedule(),
                                ])>{{ $bar['event']->nama_event }}@if ($bar['event']->isCancelled())<span class="sr-only"> (Dibatalkan)</span>@elseif ($bar['event']->hasChangedSchedule())<span class="sr-only"> (Jadwal Berubah)</span>@endif</a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        <section aria-labelledby="daftar-event" class="mt-10 sm:mt-14">
            <h2 id="daftar-event" class="text-2xl font-semibold">Event {{ $monthLabel }}</h2>

            @if ($events->isEmpty())
                <div class="mt-4 rounded-lg border border-stone-200 bg-white p-6">
                    <p>Belum ada event pada bulan ini.</p>
                    @if ($nextEvent)
                        <x-primary-button :href="$monthUrl($nextEvent->tanggal_mulai->toImmutable())" class="mt-4">Lihat event {{ $nextEvent->tanggal_mulai->locale('id')->translatedFormat('F Y') }}</x-primary-button>
                    @endif
                </div>
            @else
                <ul class="mt-5 grid gap-4 sm:grid-cols-2 sm:gap-6 lg:grid-cols-3">
                    @foreach ($events as $event)
                        <x-public-event-card :event="$event" />
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.portal>
