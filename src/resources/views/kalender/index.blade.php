@php
    $calendarUrl = fn (array $changes = []) => route('kalender.index', array_filter([
        'bulan' => $month->format('Y-m'),
        'tampilan' => $isListView ? 'daftar' : null,
        'kategori' => $categoryId,
        'lokasi' => $locationId,
        ...$changes,
    ]));
    $monthLabel = $month->locale('id')->translatedFormat('F Y');
    $maxChips = 3;
    $chipClasses = fn (string $status): string => match ($status) {
        'terpublikasi' => 'border-primary bg-primary text-white',
        'draft', 'revisi' => 'border-dashed border-primary bg-white text-primary',
        'jadwal_berubah' => 'border-accent bg-accent text-ink',
        'dibatalkan' => 'border-danger-soft bg-danger-soft text-danger-text line-through',
        default => 'border-day bg-day text-body',
    };
    $isConflictDay = fn ($date): bool => $conflicts->contains(fn (array $pair): bool => $pair['start']->lte($date) && $pair['end']->gte($date));
    $monthEvents = $events->filter(fn ($event): bool => $event->tanggal_mulai->lte($month->endOfMonth()) && $event->tanggal_selesai->gte($month));
    // Di agenda tiap event tampil sekali: di tanggal mulainya, atau di "Sedang berlangsung" bila mulai sebelum bulan ini.
    [$ongoingEvents, $startingEvents] = $monthEvents->partition(fn ($event): bool => $event->tanggal_mulai->lt($month));
    $agenda = $startingEvents->groupBy(fn ($event): string => $event->tanggal_mulai->toDateString())
        ->when($ongoingEvents->isNotEmpty(), fn ($days) => $days->prepend($ongoingEvents, 'berlangsung'));
    $conflictRanges = fn ($event) => $conflicts
        ->filter(fn (array $pair): bool => in_array($event->id_event, [$pair['events'][0]->id_event, $pair['events'][1]->id_event], true))
        ->map(fn (array $pair): string => \App\Models\Event::shortDateRange($pair['start'], $pair['end']))
        ->unique()
        ->implode('; ');
    $circle = 'focus-ring flex size-[50px] items-center justify-center rounded-full border-2 border-ink motion-safe:transition-colors';
    $fieldClasses = 'mt-1.5 block min-h-11 rounded-full border-2 border-ink bg-white px-4 py-1.5 focus:outline-3 focus:outline-offset-1 focus:outline-accent';
    $linkClasses = 'focus-ring inline-flex min-h-11 items-center rounded-lg font-semibold underline decoration-2 underline-offset-4';
    $tabClasses = 'focus-ring inline-flex min-h-11 items-center rounded-full px-5 font-semibold motion-safe:transition-colors';
@endphp

<x-layouts.dashboard title="Kalender Internal" heading="Kalender *internal*" :kicker="auth()->user()->role->label().' · Semua event, termasuk yang belum disetujui'">
    <x-slot:actions>
        <nav aria-label="Navigasi bulan" class="flex items-center gap-2">
            <a href="{{ $calendarUrl(['bulan' => $month->subMonth()->format('Y-m')]) }}" rel="prev" aria-label="Bulan sebelumnya" class="{{ $circle }} hover:bg-ink hover:text-cream">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="m15 5-7 7 7 7" /></svg>
            </a>
            <h2 class="flex min-h-[50px] min-w-40 items-center justify-center rounded-full border-2 border-ink bg-white px-5 font-semibold whitespace-nowrap">{{ $monthLabel }}</h2>
            <a href="{{ $calendarUrl(['bulan' => $month->addMonth()->format('Y-m')]) }}" rel="next" aria-label="Bulan berikutnya" class="{{ $circle }} bg-ink text-cream hover:border-primary hover:bg-primary">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="m9 5 7 7-7 7" /></svg>
            </a>
        </nav>
    </x-slot:actions>

    <div class="mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
        <form method="GET" action="{{ route('kalender.index') }}" class="flex flex-wrap items-end gap-3">
            @if ($isListView)
                <input type="hidden" name="tampilan" value="daftar">
            @endif
            <div>
                <label for="bulan" class="block text-sm font-bold">Bulan</label>
                <input id="bulan" name="bulan" type="month" value="{{ $month->format('Y-m') }}" class="{{ $fieldClasses }}">
            </div>
            @foreach (['kategori' => ['Kategori', $categoryOptions, $categoryId], 'lokasi' => ['Lokasi', $locationOptions, $locationId]] as $name => [$label, $options, $selected])
                <div class="min-w-0">
                    <label for="{{ $name }}" class="block text-sm font-bold">{{ $label }}</label>
                    <select id="{{ $name }}" name="{{ $name }}" class="{{ $fieldClasses }} w-52 max-w-full">
                        <option value="">Semua {{ Str::lower($label) }}</option>
                        @foreach ($options as $value => $text)
                            <option value="{{ $value }}" @selected($selected === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <x-button variant="secondary">Terapkan</x-button>
            @if ($categoryId || $locationId)
                <a href="{{ $calendarUrl(['kategori' => null, 'lokasi' => null]) }}" class="{{ $linkClasses }} text-primary">Hapus filter</a>
            @endif
        </form>
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
            <a href="{{ $calendarUrl(['bulan' => null]) }}" class="{{ $linkClasses }} text-primary">Bulan ini</a>
            <nav aria-label="Tampilan" class="flex rounded-full border-2 border-ink bg-white">
                <a href="{{ $calendarUrl(['tampilan' => null]) }}" @if (! $isListView) aria-current="page" @endif
                    @class([$tabClasses, 'bg-ink text-cream' => ! $isListView, 'hover:bg-line' => $isListView])>Kalender</a>
                <a href="{{ $calendarUrl(['tampilan' => 'daftar']) }}" @if ($isListView) aria-current="page" @endif
                    @class([$tabClasses, 'bg-ink text-cream' => $isListView, 'hover:bg-line' => ! $isListView])>Daftar</a>
            </nav>
        </div>
    </div>

    @if ($isListView)
        <x-staff.event-table :events="$events" :conflicting-ids="$conflictingIds" empty="Tidak ada event pada bulan ini." />
    @else
        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_280px]">
            <div class="min-w-0">
                <div class="fade-up overflow-hidden rounded-card border-2 border-ink bg-white max-sm:hidden">
                    <div class="relative overflow-x-auto" tabindex="0" role="region" aria-label="Kalender {{ $monthLabel }}">
                        <table class="w-full min-w-[700px] table-fixed border-collapse">
                            <thead class="bg-ink text-[13px] tracking-[0.06em] text-cream uppercase">
                                <tr>
                                    @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $dayName)
                                        <th scope="col" abbr="{{ $dayName }}" class="px-2 py-3 text-left font-semibold">{{ Str::substr($dayName, 0, 3) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($weeks as $week)
                                    <tr>
                                        @foreach ($week as $day)
                                            @if (! $day['date']->isSameMonth($month))
                                                <td class="h-[104px] border border-day bg-cream"></td>
                                                @continue
                                            @endif
                                            @php
                                                $isToday = $day['date']->toDateString() === $today;
                                                $hasConflict = $isConflictDay($day['date']);
                                            @endphp
                                            <td @if ($hasConflict) data-hari-bentrok="{{ $day['date']->toDateString() }}" @endif @class(['h-[104px] border border-day p-1.5 align-top', 'bg-danger-soft' => $hasConflict])>
                                                <time datetime="{{ $day['date']->toDateString() }}" @if ($isToday) aria-current="date" @endif
                                                    @class([
                                                        'inline-block min-w-8 rounded-full px-1.5 text-center font-serif text-[26px] leading-8 tabular-nums',
                                                        'bg-ink text-accent' => $isToday,
                                                        'text-danger-text' => $hasConflict && ! $isToday,
                                                    ])>{{ $day['date']->day }}</time>
                                                @if ($hasConflict)
                                                    <span class="sr-only">Bentrok lokasi</span>
                                                @endif
                                                <ul class="mt-1 space-y-1">
                                                    @foreach ($day['events']->take($maxChips) as $event)
                                                        <li>
                                                            <a href="{{ route('event.show', $event) }}"
                                                                title="{{ $event->nama_event }}, {{ $event->waktu_mulai }} WIB, {{ $event->location->nama_lokasi }}, {{ $event->hasChangedSchedule() ? 'Jadwal berubah' : \App\Models\Event::STATUS_LABELS[$event->status_event] }}"
                                                                class="focus-ring block truncate rounded-[5px] border-2 px-1.5 py-0.5 text-[11px] leading-4 font-bold hover:underline {{ $chipClasses($event->displayStatus()) }}">{{ $event->nama_event }}</a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                                @if ($day['events']->count() > $maxChips)
                                                    <a href="{{ $calendarUrl(['tampilan' => 'daftar']) }}" class="focus-ring mt-1 block rounded-[5px] px-1.5 text-[11px] leading-5 font-bold hover:underline">+{{ $day['events']->count() - $maxChips }} lainnya</a>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Pengganti kalender di layar sempit. --}}
                <ol aria-label="Agenda {{ $monthLabel }}" class="space-y-4 sm:hidden">
                    @forelse ($agenda as $date => $dayEvents)
                        @php
                            $startDate = $date === 'berlangsung' ? null : $dayEvents->first()->tanggal_mulai;
                            $hasConflict = $startDate !== null && $isConflictDay($startDate);
                        @endphp
                        <li @class(['fade-up rounded-[20px] border-2 p-4', 'border-danger bg-danger-soft' => $hasConflict, 'border-ink bg-white' => ! $hasConflict]) style="animation-delay: {{ min($loop->index, 8) * 60 }}ms">
                            <h3 @class(['font-serif text-[26px] leading-8', 'text-danger-text' => $hasConflict])>{{ $startDate?->locale('id')->translatedFormat('l, j F') ?? 'Sedang berlangsung' }}</h3>
                            <ul class="mt-2 space-y-3">
                                @foreach ($dayEvents as $event)
                                    @php($ranges = $conflictRanges($event))
                                    <li data-agenda-event="{{ $event->id_event }}" class="border-t border-line-strong pt-3">
                                        <a href="{{ route('event.show', $event) }}" @class(['focus-ring font-bold wrap-anywhere underline underline-offset-4', 'line-through' => $event->isCancelled()])>{{ $event->nama_event }}</a>
                                        @unless ($event->tanggal_mulai->isSameDay($event->tanggal_selesai))
                                            <p class="mt-1 text-sm font-semibold">{{ $event->shortDateRangeLabel() }}</p>
                                        @endunless
                                        <p class="mt-1 text-sm text-body">{{ $event->waktu_mulai }} sampai {{ $event->waktu_selesai }} WIB · {{ $event->location->nama_lokasi }}</p>
                                        @if ($ranges !== '')
                                            <p class="mt-1 text-sm font-semibold text-danger-text">Bentrok lokasi: {{ $ranges }}</p>
                                        @endif
                                        <x-badge :status="$event->displayStatus()" class="mt-2" />
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @empty
                        <li class="rounded-[20px] border-2 border-ink bg-white p-6 text-center text-body">Tidak ada event pada bulan ini.</li>
                    @endforelse
                </ol>
            </div>

            <div class="space-y-4">
                @foreach ($conflicts as $conflict)
                    <section aria-labelledby="bentrok-{{ $conflict['key'] }}" class="fade-up rounded-[20px] border-2 border-danger bg-danger-soft p-5" style="animation-delay: {{ min($loop->iteration, 6) * 60 }}ms">
                        <h3 id="bentrok-{{ $conflict['key'] }}" class="text-lg font-bold text-danger-text">Bentrok lokasi</h3>
                        <p class="mt-1 text-[15px]">{{ $conflict['location']->nama_lokasi }}, {{ \App\Models\Event::shortDateRange($conflict['start'], $conflict['end']) }}</p>
                        <ul class="mt-3 space-y-2 text-[15px]">
                            @foreach ($conflict['events'] as $event)
                                @php($permit = $event->latestPermit())
                                <li class="border-t border-danger/40 pt-2">
                                    <span class="block font-semibold wrap-anywhere">{{ $event->nama_event }}</span>
                                    <a href="{{ $permit ? route('izin.show', $permit) : route('event.show', $event) }}" class="{{ $linkClasses }} text-danger-text hover:text-ink">{{ $permit ? 'Tinjau pengajuan' : 'Lihat event' }}<span class="sr-only"> {{ $event->nama_event }}</span></a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach

                <section aria-labelledby="keterangan" class="fade-up rounded-[20px] border-2 border-ink bg-white p-5" style="animation-delay: {{ min($conflicts->count() + 1, 7) * 60 }}ms">
                    <h3 id="keterangan" class="text-lg font-bold">Keterangan</h3>
                    <ul class="mt-3 space-y-2.5 text-[15px]">
                        @foreach (['terpublikasi' => 'Terpublikasi', 'draft' => 'Draf atau perlu revisi', 'jadwal_berubah' => 'Jadwal berubah', 'dibatalkan' => 'Dibatalkan', 'diarsipkan' => 'Diarsipkan'] as $status => $label)
                            <li class="flex items-center gap-3"><span aria-hidden="true" class="w-9 shrink-0 rounded-[5px] border-2 text-center text-[11px] leading-4 font-bold {{ $chipClasses($status) }}">Abc</span>{{ $label }}</li>
                        @endforeach
                        <li class="flex items-center gap-3"><span aria-hidden="true" class="h-6 w-9 shrink-0 border border-day bg-danger-soft text-center font-serif text-lg leading-6 text-danger-text">8</span>Hari bentrok lokasi</li>
                    </ul>
                </section>
            </div>
        </div>
    @endif
</x-layouts.dashboard>
