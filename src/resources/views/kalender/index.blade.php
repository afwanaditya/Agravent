@php
    $calendarUrl = fn (array $changes = []) => route('kalender.index', array_filter([
        'bulan' => $month->format('Y-m'),
        'tampilan' => $isListView ? 'daftar' : null,
        'kategori' => $categoryId,
        'lokasi' => $locationId,
        ...$changes,
    ]));
    $statusLabels = \App\Models\Event::STATUS_LABELS;
@endphp

<x-layouts.dashboard title="Kalender Event">
    <form method="GET" action="{{ route('kalender.index') }}" class="flex flex-wrap items-end gap-3">
        @if ($isListView)
            <input type="hidden" name="tampilan" value="daftar">
        @endif
        <div>
            <label for="bulan" class="block text-sm font-medium">Bulan</label>
            <input id="bulan" name="bulan" type="month" value="{{ $month->format('Y-m') }}"
                class="mt-1.5 rounded-md border border-stone-300 bg-white px-3 py-2 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/30">
        </div>
        @foreach (['kategori' => ['Kategori', $categoryOptions, $categoryId], 'lokasi' => ['Lokasi', $locationOptions, $locationId]] as $name => [$label, $options, $selected])
            <div>
                <label for="{{ $name }}" class="block text-sm font-medium">{{ $label }}</label>
                <select id="{{ $name }}" name="{{ $name }}"
                    class="mt-1.5 rounded-md border border-stone-300 bg-white px-3 py-2 outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/30">
                    <option value="">Semua {{ Str::lower($label) }}</option>
                    @foreach ($options as $value => $text)
                        <option value="{{ $value }}" @selected($selected === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <button type="submit" class="rounded-md border border-stone-300 bg-white px-4 py-2 font-medium hover:bg-stone-100">Terapkan</button>
        @if ($categoryId || $locationId)
            <a href="{{ $calendarUrl(['kategori' => null, 'lokasi' => null]) }}" class="py-2 text-sm font-medium text-teal-800 hover:underline">Hapus filter</a>
        @endif
    </form>

    <div class="mt-8 flex flex-wrap items-center justify-between gap-4">
        <h2 class="text-xl font-semibold">{{ $month->locale('id')->translatedFormat('F Y') }}</h2>
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-medium text-teal-800">
            <a href="{{ $calendarUrl(['bulan' => $month->subMonth()->format('Y-m')]) }}" class="hover:underline">Bulan sebelumnya</a>
            <a href="{{ $calendarUrl(['bulan' => null]) }}" class="hover:underline">Bulan ini</a>
            <a href="{{ $calendarUrl(['bulan' => $month->addMonth()->format('Y-m')]) }}" class="hover:underline">Bulan berikutnya</a>
            <nav aria-label="Tampilan" class="flex overflow-hidden rounded-md border border-stone-300 bg-white">
                <a href="{{ $calendarUrl(['tampilan' => null]) }}" @if (! $isListView) aria-current="page" @endif
                    @class(['px-3 py-1.5', 'bg-teal-800 text-white' => ! $isListView, 'hover:bg-stone-100' => $isListView])>Kalender</a>
                <a href="{{ $calendarUrl(['tampilan' => 'daftar']) }}" @if ($isListView) aria-current="page" @endif
                    @class(['px-3 py-1.5', 'bg-teal-800 text-white' => $isListView, 'hover:bg-stone-100' => ! $isListView])>Daftar</a>
            </nav>
        </div>
    </div>

    @if ($isListView)
        <x-data-table :headers="['Nama event', 'Tanggal', 'Waktu', 'Lokasi', 'Kategori', 'Penyelenggara', 'Status']">
            @forelse ($events as $event)
                @php($hasConflict = in_array($event->id_event, $conflictingIds, true))
                <tr @class(['bg-amber-50' => $hasConflict])>
                    <td class="min-w-48 font-medium">
                        <a href="{{ route('event.show', $event) }}" class="text-teal-800 hover:underline">{{ $event->nama_event }}</a>
                        @if ($hasConflict)
                            <x-conflict-badge />
                        @endif
                    </td>
                    <td class="whitespace-nowrap tabular-nums">{{ $event->tanggal_mulai->format('d/m/Y') }}<br>s.d. {{ $event->tanggal_selesai->format('d/m/Y') }}</td>
                    <td class="whitespace-nowrap tabular-nums">{{ $event->waktu_mulai }}<br>s.d. {{ $event->waktu_selesai }}</td>
                    <td>{{ $event->location->nama_lokasi }}</td>
                    <td>{{ $event->category->nama_kategori }}</td>
                    <td>{{ $event->organizer->nama_organisasi }}</td>
                    <td><x-status-badge :active="$event->status_event === 'terpublikasi'">{{ $statusLabels[$event->status_event] }}</x-status-badge></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-stone-600">Tidak ada event pada bulan ini.</td></tr>
            @endforelse
        </x-data-table>
    @else
        <div class="mt-4 overflow-x-auto rounded-md border border-stone-200 bg-white">
            <table class="w-full min-w-4xl table-fixed text-sm">
                <thead class="border-b border-stone-200 text-stone-600">
                    <tr>
                        @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $dayName)
                            <th scope="col" class="px-2 py-2 text-left font-medium">{{ $dayName }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @foreach ($weeks as $week)
                        <tr class="divide-x divide-stone-200">
                            @foreach ($week as $day)
                                @php($isToday = $day['date']->toDateString() === $today)
                                <td @class(['h-28 p-1.5 align-top', 'bg-stone-50' => ! $day['date']->isSameMonth($month)])>
                                    <time datetime="{{ $day['date']->toDateString() }}" @if ($isToday) aria-current="date" @endif
                                        @class([
                                            'inline-block min-w-6 rounded px-1 text-center tabular-nums',
                                            'bg-teal-800 font-semibold text-white' => $isToday,
                                            'text-stone-500' => ! $isToday && ! $day['date']->isSameMonth($month),
                                        ])>{{ $day['date']->day }}</time>
                                    <ul class="mt-1 space-y-1">
                                        @foreach ($day['events'] as $event)
                                            @php($hasConflict = in_array($event->id_event, $conflictingIds, true))
                                            <li>
                                                <a href="{{ route('event.show', $event) }}"
                                                    title="{{ $event->nama_event }}, {{ $event->location->nama_lokasi }}, {{ $statusLabels[$event->status_event] }}"
                                                    @class([
                                                        'block rounded border px-1.5 py-1 text-xs hover:underline',
                                                        'border-amber-500 bg-amber-100 text-amber-950' => $hasConflict,
                                                        'border-teal-200 bg-teal-50 text-teal-950' => ! $hasConflict && $event->status_event === 'terpublikasi',
                                                        'border-stone-300 bg-stone-100 text-stone-800' => ! $hasConflict && $event->status_event !== 'terpublikasi',
                                                    ])>
                                                    <span class="block tabular-nums">{{ $event->waktu_mulai }}@if ($hasConflict) <strong>Bentrok</strong>@endif</span>
                                                    <span @class(['line-clamp-2', 'line-through' => $event->status_event === 'dibatalkan'])>{{ $event->nama_event }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-stone-700">
            <li class="flex items-center gap-2"><span class="size-4 rounded border border-amber-500 bg-amber-100"></span>Bentrok lokasi dan waktu</li>
            <li class="flex items-center gap-2"><span class="size-4 rounded border border-teal-200 bg-teal-50"></span>Terpublikasi</li>
            <li class="flex items-center gap-2"><span class="size-4 rounded border border-stone-300 bg-stone-100"></span>Status lain (dicoret jika dibatalkan)</li>
        </ul>
    @endif
</x-layouts.dashboard>
