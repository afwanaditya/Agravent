@php
    $indicators = \App\Models\EventEvaluation::INDICATORS;
    $eventCount = $evaluations->count();
    $excludedCount = $selectedEvents->isEmpty() ? 0 : $selectedEvents->count() - $eventCount;
@endphp

<x-layouts.dashboard title="Laporan Dampak Event" :scripts="['resources/js/laporan.js']">
    <form method="GET" action="{{ route('laporan.index') }}">
        <div class="grid gap-4 sm:grid-cols-3 lg:max-w-4xl lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
            <x-form-input name="dari" label="Event dari tanggal" type="date" :value="$filters['dari'] ?? null" :required="false" />
            <x-form-input name="sampai" label="Sampai tanggal" type="date" :value="$filters['sampai'] ?? null" :required="false" />
            <x-form-select name="kategori" label="Kategori" :options="$categoryOptions" :selected="$filters['kategori'] ?? null" placeholder="Semua kategori" :required="false" />
            <div class="flex items-center gap-4">
                <x-primary-button>Terapkan</x-primary-button>
                @if ($filters)
                    <a href="{{ route('laporan.index') }}" class="text-sm font-medium whitespace-nowrap text-teal-800 hover:underline">Hapus filter</a>
                @endif
            </div>
        </div>

        @if ($eventOptions->isNotEmpty())
            <details class="mt-4 max-w-4xl rounded-md border border-stone-300 bg-white" @if ($selectedEvents->isNotEmpty()) open @endif>
                <summary class="cursor-pointer px-3 py-2 text-sm font-medium">Pilih event untuk dibandingkan ({{ $selectedEvents->isEmpty() ? 'semua event' : $selectedEvents->count().' dipilih' }})</summary>
                <fieldset class="grid max-h-64 gap-x-6 gap-y-1 overflow-y-auto border-t border-stone-200 p-3 sm:grid-cols-2">
                    <legend class="sr-only">Event yang dibandingkan</legend>
                    @foreach ($eventOptions as $id => $event)
                        <label class="flex items-start gap-2.5 rounded px-1 py-1.5 text-sm hover:bg-stone-50">
                            <input type="checkbox" name="event[]" value="{{ $id }}" @checked($selectedEvents->has($id)) class="mt-0.5 size-4 shrink-0 accent-teal-800">
                            <span class="min-w-0 wrap-break-word">{{ $event->nama_event }} <span class="block text-stone-600">{{ $event->dateRangeLabel() }}</span></span>
                        </label>
                    @endforeach
                </fieldset>
            </details>
        @endif
    </form>

    @if ($excludedCount > 0)
        <p class="mt-4 max-w-4xl rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">{{ $excludedCount }} event yang dipilih tidak ditampilkan karena di luar rentang tanggal atau kategori.</p>
    @endif

    @if ($evaluations->isEmpty())
        <p class="mt-8 text-stone-700">{{ $filters ? 'Tidak ada data evaluasi tervalidasi yang cocok dengan filter ini.' : 'Belum ada data evaluasi yang tervalidasi.' }}</p>
    @else
        <section aria-labelledby="ringkasan" class="mt-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 id="ringkasan" class="text-xl font-semibold">Ringkasan</h2>
                    <p class="mt-1 text-sm text-stone-600">{{ $periodLabel }}. {{ $categoryLabel }}. Hanya data tervalidasi. Rata-rata dihitung per event yang datanya tersedia.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    @if ($eventCount <= $pdfLimit)
                        <a href="{{ route('laporan.pdf', $filters) }}" class="rounded-md border border-stone-300 bg-white px-4 py-2 font-medium hover:bg-stone-100">Unduh PDF</a>
                    @endif
                    <a href="{{ route('laporan.csv', $filters) }}" class="rounded-md border border-stone-300 bg-white px-4 py-2 font-medium hover:bg-stone-100">Unduh CSV</a>
                </div>
            </div>
            @if ($eventCount > $pdfLimit)
                <p class="mt-3 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">PDF memuat paling banyak {{ $pdfLimit }} event. Persempit rentang tanggal atau kategori untuk mengunduh PDF, atau unduh CSV yang memuat semuanya.</p>
            @endif

            <dl class="mt-4 grid gap-px overflow-hidden rounded-md border border-stone-200 bg-stone-200 sm:grid-cols-2 xl:grid-cols-5 [&>div]:bg-white [&>div]:p-4 [&>div:first-child]:sm:col-span-2 [&>div:first-child]:xl:col-span-1">
                <div>
                    <dt class="text-sm text-stone-600">Event dievaluasi</dt>
                    <dd class="mt-1 text-2xl font-semibold">{{ number_format($eventCount, 0, ',', '.') }}</dd>
                </div>
                @foreach ($summary as $name => $item)
                    <div>
                        <dt class="text-sm text-stone-600">{{ \App\Models\EventEvaluation::summaryLabel($name) }}</dt>
                        <dd @class(['mt-1', 'text-2xl font-semibold' => $item['value'] !== null, 'text-stone-600 italic' => $item['value'] === null])>{{ \App\Models\EventEvaluation::formatIndicator($name, $item['value']) }}</dd>
                        <dd class="mt-1 text-sm text-stone-600">{{ $item['missing'] === 0 ? 'Data semua event tersedia' : "{$item['missing']} dari {$eventCount} event belum tersedia" }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section aria-labelledby="perbandingan" class="mt-10">
            <h2 id="perbandingan" class="text-xl font-semibold">Perbandingan antar-event</h2>
            @if ($eventCount > $chartLimit)
                <p class="mt-1 text-sm text-stone-600">Grafik menampilkan {{ $chartLimit }} event terbaru dari {{ $eventCount }}. Pilih event di atas untuk membandingkan event lain; tabel di bawah memuat semuanya.</p>
            @endif
            <div class="mt-4 grid gap-4 xl:grid-cols-2">
                @foreach ($charts as $name => $rows)
                    <figure class="min-w-0 rounded-md border border-stone-200 bg-white p-4">
                        <figcaption class="font-semibold">{{ $indicators[$name]['label'] }} <span class="font-normal text-stone-600">({{ $indicators[$name]['unit'] }})</span></figcaption>
                        <div class="relative mt-3" style="height: {{ count($rows) * 52 }}px">
                            <canvas role="img" aria-label="Grafik batang {{ Str::lower($indicators[$name]['label']) }} per event. Nilainya ada di tabel indikator per event." data-grafik="{{ json_encode($rows) }}"
                                @if ($indicators[$name]['unit'] === '%') data-maksimum="100" @endif></canvas>
                        </div>
                    </figure>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="tabel-indikator" class="mt-10">
            <h2 id="tabel-indikator" class="text-xl font-semibold">Indikator per event</h2>
            <x-data-table :headers="['Event', ...array_column($indicators, 'label'), 'Sumber data', 'Periode pengumpulan']">
                @foreach ($evaluations as $evaluation)
                    <tr class="align-top">
                        <td class="min-w-56">
                            <a href="{{ route('event.show', $evaluation->event) }}" class="font-medium text-teal-800 hover:underline">{{ $evaluation->event->nama_event }}</a>
                            <span class="mt-0.5 block text-stone-600">{{ $evaluation->event->dateRangeLabel() }}, {{ $evaluation->event->category->nama_kategori }}</span>
                        </td>
                        @foreach ($indicators as $name => $indicator)
                            <td @class(['whitespace-nowrap tabular-nums', 'text-stone-600 italic' => $evaluation->{$name} === null])>{{ $evaluation->formattedIndicator($name) }}</td>
                        @endforeach
                        <td class="min-w-48">{{ $evaluation->sumber_data }}</td>
                        <td class="min-w-40">{{ $evaluation->periode_pengumpulan }}</td>
                    </tr>
                @endforeach
            </x-data-table>
        </section>
    @endif
</x-layouts.dashboard>
