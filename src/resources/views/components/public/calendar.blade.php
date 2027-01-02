{{-- Kalender bulanan beserta legendanya. "weeks" dari BuildsMonthCalendar; slot opsional tampil di samping legenda. --}}
@props(['month', 'weeks', 'today'])

<div {{ $attributes }}>
    <div class="overflow-hidden rounded-3xl border-2 border-ink bg-white">
        <div role="region" aria-label="Kalender {{ $month->locale('id')->translatedFormat('F Y') }}" tabindex="0" class="overflow-x-auto focus-visible:-outline-offset-4">
            <div class="min-w-[46rem]">
                <div class="grid grid-cols-7 bg-ink py-3 text-xs font-semibold tracking-[0.1em] text-cream uppercase">
                    @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $dayName)
                        <div class="px-3">{{ $dayName }}</div>
                    @endforeach
                </div>

                @foreach ($weeks as $week)
                    <div @class(['relative', 'border-t border-day' => ! $loop->first])>
                        <div aria-hidden="true" class="absolute inset-0 grid grid-cols-7">
                            @foreach ($week['days'] as $day)
                                <div @class([
                                    'border-day',
                                    'border-l' => ! $loop->first,
                                    'bg-success-soft' => $day->toDateString() === $today,
                                    'bg-cell' => $day->toDateString() !== $today && ! $day->isSameMonth($month),
                                ])></div>
                            @endforeach
                        </div>
                        <div class="relative grid min-h-[118px] grid-flow-dense auto-rows-min grid-cols-7 gap-y-1 pb-2">
                            @foreach ($week['days'] as $day)
                                @php($hasEvent = collect($week['bars'])->contains(fn (array $bar): bool => $loop->iteration >= $bar['column'] && $loop->iteration < $bar['column'] + $bar['span']))
                                <div class="row-start-1 px-3 pt-2" style="grid-column: {{ $loop->iteration }}">
                                    <time datetime="{{ $day->toDateString() }}" @if ($day->toDateString() === $today) aria-current="date" @endif
                                        @class(['font-serif text-[32px] leading-none', 'text-ink' => $hasEvent, 'text-day-empty' => ! $hasEvent])>{{ $day->day }}</time>
                                </div>
                            @endforeach
                            @foreach ($week['bars'] as $bar)
                                <a href="{{ route('portal.event', $bar['event']) }}" title="{{ $bar['event']->nama_event }}, {{ $bar['event']->dateRangeLabel() }}" data-animasi="bar" style="grid-column: {{ $bar['column'] }} / span {{ $bar['span'] }}"
                                    @class([
                                        'mx-1.5 min-w-0 truncate rounded-lg border px-2.5 py-1.5 text-sm font-medium hover:underline focus-visible:-outline-offset-2',
                                        'border-danger bg-danger-soft text-danger-text line-through' => $bar['event']->isCancelled(),
                                        'border-accent bg-accent text-ink' => $bar['event']->hasChangedSchedule(),
                                        'border-primary bg-primary text-white' => ! $bar['event']->isCancelled() && ! $bar['event']->hasChangedSchedule(),
                                    ])>{{ $bar['event']->nama_event }}@if ($bar['event']->isCancelled())<span class="sr-only"> (Dibatalkan)</span>@elseif ($bar['event']->hasChangedSchedule())<span class="sr-only"> (Jadwal berubah)</span>@endif</a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-x-8 gap-y-3 text-sm text-body">
        <ul aria-label="Keterangan warna" class="flex flex-wrap gap-x-6 gap-y-2">
            <li class="flex items-center gap-2"><span aria-hidden="true" class="h-3 w-6 rounded-full bg-primary"></span>Terjadwal</li>
            <li class="flex items-center gap-2"><span aria-hidden="true" class="h-3 w-6 rounded-full bg-accent"></span>Jadwal berubah</li>
            <li class="flex items-center gap-2"><span aria-hidden="true" class="h-3 w-6 rounded-full border border-danger bg-danger-soft"></span>Dibatalkan</li>
        </ul>
        {{ $slot }}
    </div>
</div>
