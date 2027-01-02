@php
    $firstConflict = $conflicts->first();
    $stats = [
        ['Bentrok jadwal', $conflicts->count(), $firstConflict
            ? $firstConflict['events'][0]->location->nama_lokasi.', '.$firstConflict['month']->locale('id')->translatedFormat('F Y')
            : 'Tidak ada bentrok'],
        ['Evaluasi menunggu validasi', $evaluationCount, 'Dari event yang sudah selesai'],
        ['Event terpublikasi', $publishedCount, 'Tampil di portal publik'],
    ];
    $numberClasses = 'my-2 font-serif text-[60px] leading-none tabular-nums';
    $linkClasses = 'focus-ring inline-flex min-h-11 items-center rounded-lg font-semibold underline decoration-2 underline-offset-4';
@endphp

<x-layouts.dashboard title="Dashboard Staf Dinas" :heading="'Selamat *'.$greeting.'*, '.auth()->user()->nama_lengkap">
    <ul aria-label="Ringkasan" class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4">
        <li class="fade-up flex flex-col rounded-[20px] border-2 border-primary bg-primary p-[22px] text-white">
            <p class="font-semibold">Perlu diverifikasi</p>
            <p data-angka="verifikasi" class="{{ $numberClasses }}">{{ $permitCount }}</p>
            <a href="{{ route('verifikasi.index') }}" class="{{ $linkClasses }} mt-auto -mb-2.5 self-start text-accent hover:text-white">Periksa sekarang</a>
        </li>
        @foreach ($stats as [$label, $count, $description])
            <li class="fade-up flex flex-col rounded-[20px] border-2 border-ink bg-white p-[22px]" style="animation-delay: {{ $loop->iteration * 60 }}ms">
                <p class="font-semibold">{{ $label }}</p>
                <p data-angka="{{ Str::before(Str::lower($label), ' ') }}" @class([$numberClasses, 'text-danger' => $loop->first && $count > 0])>{{ $count }}</p>
                <p class="mt-auto text-sm text-body">{{ $description }}</p>
            </li>
        @endforeach
    </ul>

    <div class="mt-8 grid items-start gap-6 xl:grid-cols-[minmax(0,1.9fr)_minmax(0,1fr)]">
        <section aria-labelledby="judul-antrean" class="fade-up min-w-0 rounded-[20px] border-2 border-ink bg-white p-[22px]" style="animation-delay: 240ms">
            <div class="mb-2 flex flex-wrap items-center justify-between gap-x-4">
                <h2 id="judul-antrean" class="text-xl font-semibold tracking-[-0.02em]">Antrean verifikasi</h2>
                <a href="{{ route('verifikasi.index', ['tampilan' => 'semua']) }}" class="{{ $linkClasses }} text-primary hover:text-ink">Lihat semua<span class="sr-only"> pengajuan</span></a>
            </div>
            @if ($permits->isEmpty())
                <p class="py-6 text-body">Tidak ada pengajuan yang menunggu.</p>
            @else
                <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="judul-antrean">
                    {{-- Di bawah 640px tiap baris menjadi kartu; "role" menjaga artinya sebagai tabel bagi pembaca layar. --}}
                    <table role="table" class="w-full text-left text-[15px] max-sm:block sm:min-w-[520px]">
                        <thead role="rowgroup" class="border-b border-line-strong text-sm text-body max-sm:sr-only">
                            <tr role="row">
                                <th role="columnheader" scope="col" class="px-3 py-2 font-medium">Pengajuan</th>
                                <th role="columnheader" scope="col" class="px-3 py-2 font-medium">Tanggal event</th>
                                <th role="columnheader" scope="col" class="px-3 py-2 font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup" class="max-sm:mt-2 max-sm:block max-sm:space-y-3 sm:divide-y sm:divide-line">
                            @foreach ($permits as $permit)
                                <tr role="row" class="fade-up hover:bg-cream motion-safe:transition-colors max-sm:block max-sm:space-y-2 max-sm:rounded-[14px] max-sm:border max-sm:border-line-strong max-sm:p-4" style="animation-delay: {{ 300 + $loop->index * 60 }}ms">
                                    <td role="cell" class="max-sm:block sm:px-3 sm:py-3">
                                        <a href="{{ route('izin.show', $permit) }}" class="font-bold wrap-anywhere hover:underline">{{ $permit->event->nama_event }}</a>
                                        <span class="mt-0.5 block text-sm text-body">{{ $permit->nomor_pengajuan }} · {{ $permit->event->organizer->nama_organisasi }}</span>
                                    </td>
                                    <td role="cell" class="tabular-nums max-sm:block sm:px-3 sm:py-3">{{ $permit->event->shortDateRangeLabel() }}</td>
                                    <td role="cell" class="max-sm:block sm:px-3 sm:py-3"><x-badge :status="$permit->status_izin" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section aria-labelledby="judul-perhatian" class="min-w-0">
            <h2 id="judul-perhatian" @class(['mb-3 text-xl font-semibold tracking-[-0.02em]', 'sr-only' => $conflicts->isEmpty()])>{{ $conflicts->isEmpty() ? 'Bantuan' : 'Perlu perhatian' }}</h2>
            <div class="space-y-4">
                @foreach ($conflicts as $conflict)
                    @php([$first, $second] = $conflict['events'])
                    <article class="fade-up rounded-[20px] bg-danger-soft p-[22px]" style="animation-delay: {{ 300 + min($loop->index, 5) * 60 }}ms">
                        <h3 class="font-bold text-danger-text">Bentrok di {{ $first->location->nama_lokasi }}</h3>
                        <p class="mt-1 text-[15px] wrap-anywhere">{{ $first->nama_event }} dan {{ $second->nama_event }}, {{ \App\Models\Event::shortDateRange($conflict['start'], $conflict['end']) }}.</p>
                        <a href="{{ route('kalender.index', ['bulan' => $conflict['month']->format('Y-m'), 'lokasi' => $first->id_lokasi]) }}" class="{{ $linkClasses }} -mb-2.5 text-danger-text hover:text-ink">Buka di kalender</a>
                    </article>
                @endforeach
                <article class="fade-up rounded-[20px] border-2 border-line-strong bg-cream p-[22px]" style="animation-delay: {{ 300 + min($conflicts->count(), 6) * 60 }}ms">
                    <h3 class="font-bold">Panduan staf</h3>
                    <p class="mt-1 text-[15px] text-body">Petunjuk penggunaan Agravent untuk staf dinas.</p>
                    <a href="{{ route('panduan.index') }}" class="{{ $linkClasses }} -mb-2.5 text-primary hover:text-ink">Buka panduan</a>
                </article>
            </div>
        </section>
    </div>
</x-layouts.dashboard>
