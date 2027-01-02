<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsMonthCalendar;
use App\Http\Controllers\Concerns\ReadsQueryFilters;
use App\Http\Controllers\Concerns\ResolvesRequestedMonth;
use App\Models\Event;
use App\Models\EventCategory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    private const RELATED_LIMIT = 3;

    private const NEAREST_LIMIT = 10;

    use BuildsMonthCalendar;
    use ReadsQueryFilters;
    use ResolvesRequestedMonth;

    public function index(Request $request): View
    {
        $month = $this->requestedMonth($request->query('bulan'));
        $categoryOptions = EventCategory::active()->orderBy('nama_kategori')->pluck('nama_kategori', 'id_kategori');
        $selectedCategory = $this->selectedOption($request->query('kategori'), $categoryOptions);

        $calendarEvents = Event::query()
            ->publiclyVisible()
            ->with(['category', 'location', 'promotion'])
            ->betweenDates(...$this->calendarRange($month))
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
            'weeks' => $this->weeks($filteredEvents, $month),
            'categoryOptions' => $categoryOptions,
            'selectedCategory' => $selectedCategory,
            'nearestEvents' => $monthEvents->isEmpty() ? $this->nearestEvents($month) : new Collection,
            'today' => CarbonImmutable::today('Asia/Jakarta')->toDateString(),
        ]);
    }

    public function show(Event $event): View
    {
        abort_unless($event->isPubliclyVisible(), 404);

        return view('portal.show', [
            'event' => $event->load(['category', 'location', 'organizer']),
            'promotion' => $event->livePromotion(),
            'relatedEvents' => $this->relatedEvents($event),
        ]);
    }

    /**
     * Event terbit lain yang belum selesai: yang berlangsung di bulan yang sama
     * lebih dulu, lalu yang sekategori. Event selesai, mulai dari yang terbaru,
     * hanya mengisi tempat yang tersisa.
     *
     * @return Collection<int, Event>
     */
    private function relatedEvents(Event $event): Collection
    {
        $today = CarbonImmutable::today('Asia/Jakarta')->toDateString();

        return Event::query()
            ->where('status_event', Event::STATUS_PUBLISHED)
            ->whereKeyNot($event->getKey())
            ->with(['location', 'promotion'])
            ->orderByRaw('CASE WHEN tanggal_selesai >= ? THEN 0 ELSE 1 END', [$today])
            ->orderByRaw('CASE WHEN tanggal_mulai <= ? AND tanggal_selesai >= ? THEN 0 WHEN id_kategori = ? THEN 1 ELSE 2 END', [
                $event->tanggal_mulai->toImmutable()->endOfMonth()->toDateString(),
                $event->tanggal_mulai->toImmutable()->startOfMonth()->toDateString(),
                $event->id_kategori,
            ])
            ->orderByRaw('CASE WHEN tanggal_selesai >= ? THEN tanggal_mulai END', [$today])
            ->orderByDesc('tanggal_selesai')
            ->orderBy('id_event')
            ->limit(self::RELATED_LIMIT)
            ->get();
    }

    /**
     * Pengganti saat bulan yang dibuka kosong: event terbit terdekat sejak bulan
     * itu, dan paling awal sejak hari ini.
     *
     * @return Collection<int, Event>
     */
    private function nearestEvents(CarbonImmutable $month): Collection
    {
        $from = max($month->toDateString(), CarbonImmutable::today('Asia/Jakarta')->toDateString());

        return Event::query()
            ->where('status_event', Event::STATUS_PUBLISHED)
            ->with(['location', 'promotion'])
            ->whereDate('tanggal_selesai', '>=', $from)
            ->orderBy('tanggal_mulai')
            ->orderBy('id_event')
            ->limit(self::NEAREST_LIMIT)
            ->get();
    }
}
