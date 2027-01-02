<?php

namespace App\View\Composers;

use App\Models\Event;
use App\Models\EventEvaluation;
use App\Models\PermitApplication;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\View\View;

/**
 * Data dashboard staf dinas. Hanya membaca data.
 */
class StaffDashboardComposer
{
    private const QUEUE_LIMIT = 5;

    public function compose(View $view): void
    {
        $view->with([
            'greeting' => $this->greeting(now('Asia/Jakarta')->hour),
            'permitCount' => PermitApplication::whereIn('status_izin', PermitApplication::VERIFIABLE_STATUSES)->count(),
            'evaluationCount' => EventEvaluation::where('status_validasi', EventEvaluation::STATUS_PENDING)->count(),
            'publishedCount' => Event::where('status_event', Event::STATUS_PUBLISHED)->count(),
            'permits' => $this->permits(),
            'conflicts' => $this->conflicts(),
        ]);
    }

    private function greeting(int $hour): string
    {
        return match (true) {
            $hour >= 4 && $hour < 11 => 'pagi',
            $hour >= 11 && $hour < 15 => 'siang',
            $hour >= 15 && $hour < 18 => 'sore',
            default => 'malam',
        };
    }

    /**
     * Yang perlu diverifikasi lebih dulu, lalu yang sedang direvisi penyelenggara.
     *
     * @return Collection<int, PermitApplication>
     */
    private function permits(): Collection
    {
        return PermitApplication::query()
            ->with('event.organizer')
            ->whereIn('status_izin', [...PermitApplication::VERIFIABLE_STATUSES, PermitApplication::STATUS_NEEDS_REVISION])
            ->orderByRaw('CASE WHEN status_izin = ? THEN 1 ELSE 0 END', [PermitApplication::STATUS_NEEDS_REVISION])
            ->orderBy('id_izin')
            ->limit(self::QUEUE_LIMIT)
            ->get();
    }

    /**
     * Pasangan event yang bentrok dan belum lewat, diurutkan dari tanggal bentrok terdekat.
     *
     * @return SupportCollection<int, array{events: array{Event, Event}, start: CarbonInterface, end: CarbonInterface, month: CarbonInterface}>
     */
    private function conflicts(): SupportCollection
    {
        $today = CarbonImmutable::parse(now('Asia/Jakarta')->toDateString());
        $events = Event::query()
            ->with('location')
            ->whereNotIn('status_event', [Event::STATUS_CANCELLED, Event::STATUS_ARCHIVED])
            ->whereDate('tanggal_selesai', '>=', $today->toDateString())
            ->orderBy('tanggal_mulai')
            ->orderBy('id_event')
            ->get()
            ->keyBy('id_event');

        return Event::conflictsFor($events)
            ->flatMap(fn (Collection $others, int $eventId): array => $others
                ->filter(fn (Event $other): bool => $other->id_event > $eventId && $events->has($other->id_event))
                ->map(function (Event $other) use ($events, $eventId, $today): array {
                    $start = $events[$eventId]->tanggal_mulai->max($other->tanggal_mulai);

                    return [
                        'events' => [$events[$eventId], $other],
                        'start' => $start,
                        'end' => $events[$eventId]->tanggal_selesai->min($other->tanggal_selesai),
                        'month' => $start->max($today),
                    ];
                })
                ->all())
            ->sortBy(fn (array $conflict): string => $conflict['start']->toDateString())
            ->values();
    }
}
