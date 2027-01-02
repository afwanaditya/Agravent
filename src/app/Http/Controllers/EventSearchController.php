<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsMonthCalendar;
use App\Http\Controllers\Concerns\ReadsQueryFilters;
use App\Http\Controllers\Concerns\ResolvesRequestedMonth;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventSearchController extends Controller
{
    use BuildsMonthCalendar;
    use ReadsQueryFilters;
    use ResolvesRequestedMonth;

    private const PER_PAGE = 12;

    private const MAX_PAGE = 100000;

    public function __invoke(Request $request): View|RedirectResponse
    {
        $categoryOptions = EventCategory::active()->orderBy('nama_kategori')->pluck('nama_kategori', 'id_kategori');
        $locations = Location::active()->orderBy('nama_lokasi')->get(['id_lokasi', 'nama_lokasi', 'kecamatan']);
        $locationOptions = $locations->pluck('nama_lokasi', 'id_lokasi');
        $districtOptions = $locations->pluck('kecamatan', 'kecamatan')->sort();

        [$from, $until] = $this->dateRange($request);

        $filters = array_filter([
            'q' => $this->keywords($request->query('q')),
            'dari' => $from?->toDateString(),
            'sampai' => $until?->toDateString(),
            'kategori' => $this->selectedOption($request->query('kategori'), $categoryOptions),
            'lokasi' => $this->selectedOption($request->query('lokasi'), $locationOptions),
            'kecamatan' => $this->selectedOption($request->query('kecamatan'), $districtOptions),
        ], fn (?string $value): bool => $value !== null);

        // Filter tanpa bulan berarti mencari di semua bulan, sehingga kalendernya tidak ditampilkan.
        $requestedMonth = $this->validMonth($request->query('bulan'));
        $showsCalendar = $requestedMonth !== null || $filters === [];
        $month = $this->requestedMonth($request->query('bulan'));

        $matchingEvents = Event::query()
            ->publiclyVisible()
            ->betweenDates($from, $until)
            ->when($filters['q'] ?? null, fn (Builder $query, string $keywords) => $query->matchingKeywords($keywords))
            ->when($filters['kategori'] ?? null, fn (Builder $query, string $id) => $query->where('id_kategori', (int) $id))
            ->when($filters['lokasi'] ?? null, fn (Builder $query, string $id) => $query->where('id_lokasi', (int) $id))
            ->when($filters['kecamatan'] ?? null, fn (Builder $query, string $district) => $query->whereRelation('location', 'kecamatan', $district));

        $events = $matchingEvents->clone()
            ->with(['category', 'location', 'promotion'])
            ->upcomingFirst()
            ->paginate(self::PER_PAGE, page: min(Paginator::resolveCurrentPage(), self::MAX_PAGE))
            ->appends([...$filters, ...($requestedMonth ? ['bulan' => $requestedMonth->format('Y-m')] : [])]);

        if ($events->currentPage() > $events->lastPage()) {
            return redirect()->to($events->url($events->lastPage()));
        }

        $calendarEvents = $showsCalendar
            ? $matchingEvents->betweenDates(...$this->calendarRange($month))
                ->orderBy('tanggal_mulai')->orderBy('waktu_mulai')->orderBy('id_event')->get()
            : new EloquentCollection;

        return view('portal.search', [
            'showsCalendar' => $showsCalendar,
            'month' => $month,
            'requestedMonth' => $requestedMonth,
            'weeks' => $showsCalendar ? $this->weeks($calendarEvents, $month) : [],
            'today' => CarbonImmutable::today('Asia/Jakarta')->toDateString(),
            'events' => $events,
            'filters' => $filters,
            'filterLabels' => $this->filterLabels($filters, $categoryOptions, $locationOptions),
            'categoryOptions' => $categoryOptions,
            'locationOptions' => $locationOptions,
            'districtOptions' => $districtOptions,
        ]);
    }

    private function keywords(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $keywords = Str::squish(preg_replace('/\p{C}+/u', ' ', mb_scrub($value)));

        return $keywords === '' ? null : Str::substr($keywords, 0, 100);
    }

    /**
     * Teks filter aktif untuk ditampilkan di atas hasil.
     *
     * @param  array<string, string>  $filters
     * @param  Collection<int, string>  $categoryOptions
     * @param  Collection<int, string>  $locationOptions
     * @return array<string, string>
     */
    private function filterLabels(array $filters, Collection $categoryOptions, Collection $locationOptions): array
    {
        $formatDate = fn (string $date): string => CarbonImmutable::parse($date)->locale('id')->translatedFormat('j M Y');
        $labels = [];

        foreach ($filters as $name => $value) {
            $labels[$name] = match ($name) {
                'q' => "\"{$value}\"",
                'dari' => 'Mulai '.$formatDate($value),
                'sampai' => 'Sampai '.$formatDate($value),
                'kategori' => $categoryOptions[$value],
                'lokasi' => $locationOptions[$value],
                'kecamatan' => "Kecamatan {$value}",
            };
        }

        return $labels;
    }
}
