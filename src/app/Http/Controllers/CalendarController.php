<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesRequestedMonth;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Location;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    use ResolvesRequestedMonth;

    public function __invoke(Request $request): View
    {
        $categoryOptions = EventCategory::orderBy('nama_kategori')->pluck('nama_kategori', 'id_kategori');
        $locationOptions = Location::orderBy('nama_lokasi')->pluck('nama_lokasi', 'id_lokasi');

        $month = $this->requestedMonth($request->query('bulan'));
        $isListView = $request->query('tampilan') === 'daftar';
        $categoryId = $categoryOptions->has($request->integer('kategori')) ? $request->integer('kategori') : null;
        $locationId = $locationOptions->has($request->integer('lokasi')) ? $request->integer('lokasi') : null;

        $firstDay = $isListView ? $month : $month->startOfWeek(CarbonInterface::MONDAY);
        $lastDay = $isListView ? $month->endOfMonth() : $month->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);

        $events = Event::query()
            ->with(['category', 'location', 'organizer'])
            ->betweenDates($firstDay, $lastDay)
            ->when($categoryId, fn (Builder $query) => $query->where('id_kategori', $categoryId))
            ->when($locationId, fn (Builder $query) => $query->where('id_lokasi', $locationId))
            ->orderBy('tanggal_mulai')
            ->orderBy('waktu_mulai')
            ->orderBy('id_event')
            ->get();

        return view('kalender.index', [
            'month' => $month,
            'isListView' => $isListView,
            'categoryId' => $categoryId,
            'locationId' => $locationId,
            'categoryOptions' => $categoryOptions,
            'locationOptions' => $locationOptions,
            'events' => $events,
            'weeks' => $isListView ? [] : $this->weeks($events, $firstDay, $lastDay),
            'conflictingIds' => Event::conflictingIds($events),
            'today' => CarbonImmutable::today('Asia/Jakarta')->toDateString(),
        ]);
    }

    /**
     * @param  Collection<int, Event>  $events
     * @return array<int, array<int, array{date: CarbonImmutable, events: Collection<int, Event>}>>
     */
    private function weeks(Collection $events, CarbonImmutable $firstDay, CarbonImmutable $lastDay): array
    {
        $days = [];

        for ($date = $firstDay; $date->lte($lastDay); $date = $date->addDay()) {
            $days[] = [
                'date' => $date,
                'events' => $events->filter(
                    fn (Event $event): bool => $event->tanggal_mulai->lte($date) && $event->tanggal_selesai->gte($date)
                ),
            ];
        }

        return array_chunk($days, 7);
    }
}
