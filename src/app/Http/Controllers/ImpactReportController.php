<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReadsQueryFilters;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventEvaluation;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImpactReportController extends Controller
{
    use ReadsQueryFilters;

    /**
     * Batas batang per grafik agar tetap terbaca; tabel dan ekspor tetap lengkap.
     */
    private const CHART_LIMIT = 30;

    /**
     * Dompdf butuh sekitar 20 ms per event; batas ini menjaga PDF di bawah 10 detik (KNF-01).
     */
    private const PDF_LIMIT = 300;

    public function index(Request $request): View
    {
        $report = $this->report($request);

        return view('laporan.index', [
            ...$report,
            'charts' => $this->charts($report['evaluations']->take(self::CHART_LIMIT)),
            'chartLimit' => self::CHART_LIMIT,
            'pdfLimit' => self::PDF_LIMIT,
        ]);
    }

    public function pdf(Request $request): Response|RedirectResponse
    {
        $report = $this->report($request);

        if ($report['evaluations']->count() > self::PDF_LIMIT) {
            return redirect()->route('laporan.index', $report['filters']);
        }

        $printedAt = now('Asia/Jakarta')->locale('id');
        $pdf = Pdf::loadView('laporan.pdf', [...$report, 'printedAt' => $printedAt])
            ->setPaper('a4', 'landscape')
            ->setOption('isFontSubsettingEnabled', true);

        $pdf->render();
        $font = $pdf->getDomPDF()->getFontMetrics()->getFont('DejaVu Sans');
        $pdf->getCanvas()->page_text(740, 566, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 7, [0.34, 0.33, 0.31]);

        return $pdf->download($this->filename('pdf'));
    }

    /**
     * Titik koma dan koma desimal mengikuti pengaturan regional Indonesia di
     * Excel; BOM membuat Excel membaca berkas sebagai UTF-8.
     */
    public function csv(Request $request): StreamedResponse
    {
        $evaluations = $this->report($request)['evaluations'];

        return response()->streamDownload(function () use ($evaluations): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\u{FEFF}");
            $write = fn (array $row): int|false => fputcsv($output, $row, ';', '"', '', "\r\n");

            $write([
                'Nama event', 'Kategori', 'Lokasi', 'Tanggal mulai', 'Tanggal selesai',
                ...array_map(fn (array $indicator): string => "{$indicator['label']} ({$indicator['unit']})", array_values(EventEvaluation::INDICATORS)),
                'Sumber data', 'Periode pengumpulan',
            ]);

            foreach ($evaluations as $evaluation) {
                $event = $evaluation->event;

                $write([
                    $this->spreadsheetText($event->nama_event),
                    $this->spreadsheetText($event->category->nama_kategori),
                    $this->spreadsheetText($event->location->nama_lokasi),
                    $event->tanggal_mulai->format('d/m/Y'),
                    $event->tanggal_selesai->format('d/m/Y'),
                    ...array_map(
                        fn (string $name): string => $evaluation->{$name} === null ? '' : EventEvaluation::formatNumber($name, $evaluation->{$name}, ''),
                        array_keys(EventEvaluation::INDICATORS),
                    ),
                    $this->spreadsheetText($evaluation->sumber_data),
                    $this->spreadsheetText($evaluation->periode_pengumpulan),
                ]);
            }

            fclose($output);
        }, $this->filename('csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Data laporan sesuai filter aktif; dipakai bersama oleh dashboard, PDF, dan CSV.
     *
     * @return array<string, mixed>
     */
    private function report(Request $request): array
    {
        $allEvaluations = $this->latestValidatedEvaluations();
        $categoryOptions = EventCategory::orderBy('nama_kategori')->pluck('nama_kategori', 'id_kategori');
        $eventOptions = $allEvaluations->mapWithKeys(fn (EventEvaluation $evaluation): array => [$evaluation->id_event => $evaluation->event]);

        [$from, $until] = $this->dateRange($request);
        $categoryId = $this->selectedOption($request->query('kategori'), $categoryOptions);
        $requestedIds = array_filter((array) $request->query('event'), is_string(...));
        $selectedEvents = $eventOptions->only($requestedIds);

        $evaluations = $allEvaluations
            ->filter(fn (EventEvaluation $evaluation): bool => $this->matches($evaluation->event, $from, $until, $categoryId))
            ->when($selectedEvents->isNotEmpty(), fn (Collection $matching) => $matching->whereIn('id_event', $selectedEvents->keys()))
            ->values();

        return [
            'evaluations' => $evaluations,
            'summary' => EventEvaluation::summarize($evaluations),
            'filters' => array_filter([
                'dari' => $from?->toDateString(),
                'sampai' => $until?->toDateString(),
                'kategori' => $categoryId,
                'event' => $selectedEvents->keys()->all(),
            ]),
            'periodLabel' => $this->periodLabel($from, $until),
            'categoryLabel' => $categoryId === null ? 'Semua kategori' : $categoryOptions[$categoryId],
            'selectedEvents' => $selectedEvents,
            'categoryOptions' => $categoryOptions,
            'eventOptions' => $eventOptions,
        ];
    }

    /**
     * Satu evaluasi tervalidasi terbaru per event, diurutkan dari event terbaru.
     *
     * @return Collection<int, EventEvaluation>
     */
    private function latestValidatedEvaluations(): Collection
    {
        return EventEvaluation::query()
            ->validated()
            ->with(['event.category', 'event.location'])
            ->get()
            ->toBase()
            ->sortBy([['validated_at', 'desc'], ['id_evaluasi', 'desc']])
            ->unique('id_event')
            ->sortBy([
                fn (EventEvaluation $a, EventEvaluation $b): int => $b->event->tanggal_mulai <=> $a->event->tanggal_mulai,
                ['id_event', 'desc'],
            ])
            ->values();
    }

    /**
     * Event masuk rentang jika tanggal pelaksanaannya beririsan dengan rentang itu.
     */
    private function matches(Event $event, ?CarbonImmutable $from, ?CarbonImmutable $until, ?string $categoryId): bool
    {
        return ($from === null || $event->tanggal_selesai->toDateString() >= $from->toDateString())
            && ($until === null || $event->tanggal_mulai->toDateString() <= $until->toDateString())
            && ($categoryId === null || $event->id_kategori === (int) $categoryId);
    }

    /**
     * @param  Collection<int, EventEvaluation>  $evaluations
     * @return array<string, array<int, array{event: string, value: ?float, label: string}>>
     */
    private function charts(Collection $evaluations): array
    {
        $charts = [];

        foreach (EventEvaluation::COMPARED_INDICATORS as $name) {
            $charts[$name] = $evaluations->map(fn (EventEvaluation $evaluation): array => [
                'event' => $evaluation->event->nama_event,
                'value' => $evaluation->{$name} === null ? null : (float) $evaluation->{$name},
                'label' => $evaluation->formattedIndicator($name),
            ])->all();
        }

        return $charts;
    }

    private function periodLabel(?CarbonImmutable $from, ?CarbonImmutable $until): string
    {
        $format = fn (CarbonImmutable $date): string => $date->locale('id')->translatedFormat('j F Y');

        return match (true) {
            $from !== null && $until !== null => "{$format($from)} s.d. {$format($until)}",
            $from !== null => "Mulai {$format($from)}",
            $until !== null => "Sampai {$format($until)}",
            default => 'Semua tanggal',
        };
    }

    /**
     * Teks yang diawali karakter rumus diberi tanda petik agar tidak dijalankan Excel.
     */
    private function spreadsheetText(string $text): string
    {
        return preg_match('/^\s*[=+\-@]/u', $text) === 1 ? "'{$text}" : $text;
    }

    private function filename(string $extension): string
    {
        return 'laporan-dampak-event-'.now('Asia/Jakarta')->toDateString().".{$extension}";
    }
}
