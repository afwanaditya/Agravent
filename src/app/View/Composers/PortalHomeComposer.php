<?php

namespace App\View\Composers;

use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

/**
 * Data tambahan halaman utama portal. Hanya membaca data.
 */
class PortalHomeComposer
{
    private const FEATURED_LIMIT = 3;

    private const UPCOMING_LIMIT = 10;

    /**
     * Bulan berjalan menampilkan event terdekat dari hari ini. Bulan lain
     * memakai event bulan itu yang sudah diambil controller.
     */
    public function compose(View $view): void
    {
        $data = $view->getData();
        $isCurrentMonth = $data['month']->format('Y-m') === substr($data['today'], 0, 7);
        $listedEvents = $isCurrentMonth ? $this->upcomingEvents($data['today']) : $data['events'];

        $view->with([
            'isCurrentMonth' => $isCurrentMonth,
            'listedEvents' => $listedEvents,
            'featuredEvents' => $listedEvents
                ->where('status_event', Event::STATUS_PUBLISHED)
                ->take(self::FEATURED_LIMIT),
            'categoryOptions' => EventCategory::active()->orderBy('nama_kategori')->pluck('nama_kategori', 'id_kategori'),
        ]);
    }

    /**
     * @return Collection<int, Event>
     */
    private function upcomingEvents(string $today): Collection
    {
        return Event::query()
            ->publiclyVisible()
            ->with(['category', 'location', 'promotion'])
            ->whereDate('tanggal_selesai', '>=', $today)
            ->orderBy('tanggal_mulai')
            ->orderBy('waktu_mulai')
            ->orderBy('id_event')
            ->limit(self::UPCOMING_LIMIT)
            ->get();
    }
}
