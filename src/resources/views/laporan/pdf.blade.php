@php
    $indicators = \App\Models\EventEvaluation::INDICATORS;
    $eventCount = $evaluations->count();
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <title>Laporan Perbandingan Dampak Event</title>
        <style>
            @page { margin: 12mm 12mm 16mm; }
            body { font-family: 'DejaVu Sans', sans-serif; font-size: 8px; line-height: 1.35; color: #1c1917; margin: 0; }
            .kop { text-align: center; border-bottom: 2px solid #1c1917; padding-bottom: 8px; }
            .kop p { margin: 0; font-size: 15px; font-weight: bold; }
            h1 { font-size: 13px; text-align: center; margin: 12px 0 10px; }
            h2 { font-size: 10px; margin: 14px 0 5px; }
            table { width: 100%; border-collapse: collapse; }
            .keterangan td { padding: 1px 0; vertical-align: top; }
            .keterangan td:first-child { width: 90px; color: #57534e; }
            .data { table-layout: fixed; }
            .data th, .data td { border: 0.5px solid #a8a29e; padding: 3px 4px; vertical-align: top; text-align: left; word-wrap: break-word; }
            .data th { background: #f0efed; }
            .data tr { page-break-inside: avoid; }
            .data .angka { text-align: right; }
            .kosong { color: #57534e; font-style: italic; }
            .catatan { margin: 5px 0 0; color: #57534e; }
        </style>
    </head>
    <body>
        <div class="kop"><p>Dinas Pariwisata Kota Yogyakarta</p></div>
        <h1>Laporan Perbandingan Dampak Event</h1>

        <table class="keterangan">
            <tr><td>Periode event</td><td>{{ $periodLabel }}</td></tr>
            <tr><td>Kategori</td><td>{{ $categoryLabel }}</td></tr>
            <tr><td>Event dipilih</td><td>{{ $selectedEvents->isEmpty() ? 'Semua event' : $selectedEvents->pluck('nama_event')->join(', ') }}</td></tr>
            <tr><td>Dicetak</td><td>{{ $printedAt->translatedFormat('j F Y H:i') }} WIB</td></tr>
        </table>

        <h2>Ringkasan statistik</h2>
        <table class="data">
            <thead><tr><th>Statistik</th><th>Nilai</th><th>Ketersediaan data</th></tr></thead>
            <tbody>
                <tr><td>Event dievaluasi</td><td>{{ number_format($eventCount, 0, ',', '.') }} event</td><td>Hanya data tervalidasi</td></tr>
                @foreach ($summary as $name => $item)
                    <tr>
                        <td>{{ \App\Models\EventEvaluation::summaryLabel($name) }}</td>
                        <td @class(['kosong' => $item['value'] === null])>{{ \App\Models\EventEvaluation::formatIndicator($name, $item['value']) }}</td>
                        <td>{{ $item['missing'] === 0 ? 'Data semua event tersedia' : "{$item['missing']} dari {$eventCount} event belum tersedia" }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="catatan">Rata-rata dihitung per event. Event yang datanya belum tersedia tidak ikut dihitung.</p>

        <h2>Indikator per event</h2>
        @if ($evaluations->isEmpty())
            <p>Tidak ada data evaluasi tervalidasi yang cocok dengan filter ini.</p>
        @endif
        {{-- Tabel dipecah karena dompdf melambat pada satu tabel yang sangat panjang. --}}
        @foreach ($evaluations->chunk(50) as $chunk)
            <table class="data">
                <thead>
                    <tr>
                        <th style="width: 16%">Event</th>
                        @foreach ($indicators as $indicator)
                            <th class="angka">{{ $indicator['label'] }} ({{ $indicator['unit'] === 'Rupiah' ? 'Rp' : $indicator['unit'] }})</th>
                        @endforeach
                        <th style="width: 13%">Sumber data</th>
                        <th style="width: 10%">Periode pengumpulan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($chunk as $evaluation)
                        <tr>
                            <td>{{ $evaluation->event->nama_event }}<br>{{ $evaluation->event->dateRangeLabel() }}<br>{{ $evaluation->event->category->nama_kategori }}</td>
                            @foreach ($indicators as $name => $indicator)
                                <td @class(['angka', 'kosong' => $evaluation->{$name} === null])>{{ $evaluation->formattedIndicator($name) }}</td>
                            @endforeach
                            <td>{{ $evaluation->sumber_data }}</td>
                            <td>{{ $evaluation->periode_pengumpulan }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach
    </body>
</html>
