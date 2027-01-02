<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReadsQueryFilters;
use App\Http\Controllers\Concerns\ResolvesRequestedMonth;
use App\Models\Event;
use App\Models\EventCategory;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    use ReadsQueryFilters;
    use ResolvesRequestedMonth;

    public function index(Request $request): View
    {
        $month = $this->requestedMonth($request->query('bulan'));
        $categoryOptions = EventCategory::active()->orderBy('nama_kategori')->pluck('nama_kategori', 'id_kategori');
        $selectedCategory = $this->selectedOption($request->query('kategori'), $categoryOptions);
        $firstDay = $month->startOfWeek(CarbonInterface::MONDAY);
        $lastDay = $month->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);

        $calendarEvents = Event::query()
            ->publiclyVisible()
            ->with(['category', 'location', 'promotion'])
            ->betweenDates($firstDay, $lastDay)
            ->orderBy('tanggal_mulai')
            ->orderBy('waktu_mulai')
            ->orderBy('id_event')
            ->get();

        $monthEvents = $calendarEvents->filter(
            fn (Event $event): bool => $event->tanggal_mulai->lte($month->endOfMonth()) && $event->tanggal_selesai->gte($month)
        );

        // Filter kategori hanya berlaku untuk kalender, bukan daftar event bulan ini.
        $filteredEvents = $selectedCategory === null
            ? $calendarEvents
            : $calendarEvents->where('id_kategori', (int) $selectedCategory);

        return view('portal.index', [
            'month' => $month,
            'events' => $monthEvents,
            'weeks' => $this->weeks($filteredEvents, $firstDay, $lastDay),
            'categoryOptions' => $categoryOptions,
            'selectedCategory' => $selectedCategory,
            'nextEvent' => $monthEvents->isEmpty() ? $this->firstEventAfter($month) : null,
            'today' => CarbonImmutable::today('Asia/Jakarta')->toDateString(),
        ]);
    }

    public function show(Event $event): View
    {
        abort_unless($event->isPubliclyVisible(), 404);

        return view('portal.show', [
            'event' => $event->load(['category', 'location', 'organizer']),
            'promotion' => $event->livePromotion(),
        ]);
    }

    private function firstEventAfter(CarbonImmutable $month): ?Event
    {
        return Event::query()
            ->publiclyVisible()
            ->whereDate('tanggal_mulai', '>', $month->endOfMonth()->toDateString())
            ->orderBy('tanggal_mulai')
            ->first();
    }

    /**
     * Hari per minggu beserta kolom awal (1 = Senin) dan panjang bilah tiap event.
     *
     * @param  Collection<int, Event>  $events
     * @return array<int, array{days: array<int, CarbonImmutable>, bars: array<int, array{event: Event, column: int, span: int}>}>
     */
    private function weeks(Collection $events, CarbonImmutable $firstDay, CarbonImmutable $lastDay): array
    {
        $weeks = [];

        for ($monday = $firstDay; $monday->lte($lastDay); $monday = $monday->addWeek()) {
            $days = array_map(fn (int $offset): CarbonImmutable => $monday->addDays($offset), range(0, 6));
            $bars = [];

            foreach ($events as $event) {
                $activeDays = array_keys(array_filter(
                    $days,
                    fn (CarbonImmutable $day): bool => $event->tanggal_mulai->lte($day) && $event->tanggal_selesai->gte($day),
                ));

                if ($activeDays !== []) {
                    $bars[] = ['event' => $event, 'column' => $activeDays[0] + 1, 'span' => count($activeDays)];
                }
            }

            $weeks[] = ['days' => $days, 'bars' => $bars];
        }

        return $weeks;
    }
}
