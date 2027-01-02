<?php

namespace App\View\Composers;

use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

/**
 * Data tambahan halaman utama portal. Hanya membaca data.
 */
class PortalHomeComposer
{
    private const COLLAGE_SIZE = 3;

    private const PAST_LIMIT = 4;

    public function compose(View $view): void
    {
        $data = $view->getData();

        $view->with([
            'isCurrentMonth' => $data['month']->format('Y-m') === substr($data['today'], 0, 7),
            'collageEvents' => $this->nearestEventsWithPoster($data['today']),
            'categories' => $this->categories(),
            'pastEvents' => $this->pastEvents(),
        ]);
    }

    /**
     * @return Collection<int, Event>
     */
    private function nearestEventsWithPoster(string $today): Collection
    {
        return Event::query()
            ->where('status_event', Event::STATUS_PUBLISHED)
            ->whereHas('promotion', fn (Builder $query) => $query->withLivePoster())
            ->with('promotion')
            ->whereDate('tanggal_selesai', '>=', $today)
            ->orderBy('tanggal_mulai')
            ->orderBy('id_event')
            ->limit(self::COLLAGE_SIZE)
            ->get();
    }

    /**
     * Kategori aktif beserta jumlah event publik dan poster terbarunya.
     *
     * @return Collection<int, EventCategory>
     */
    private function categories(): Collection
    {
        return EventCategory::active()
            ->withCount(['events' => fn (Builder $query) => $query->publiclyVisible()])
            ->with('latestEventWithPoster.promotion')
            ->orderBy('nama_kategori')
            ->get();
    }

    /**
     * Event selesai, yang berposter lebih dulu. Kosong jika belum ada satu pun
     * yang berposter, sehingga galerinya tidak ditampilkan.
     *
     * @return Collection<int, Event>
     */
    private function pastEvents(): Collection
    {
        $events = Event::query()
            ->where('status_event', Event::STATUS_PUBLISHED)
            ->completed()
            ->withExists(['promotion as has_poster' => fn (Builder $query) => $query->withLivePoster()])
            ->with('promotion')
            ->orderByDesc('has_poster')
            ->orderByDesc('tanggal_selesai')
            ->orderByDesc('id_event')
            ->limit(self::PAST_LIMIT)
            ->get();

        return $events->first()?->has_poster ? $events : new Collection;
    }
}
