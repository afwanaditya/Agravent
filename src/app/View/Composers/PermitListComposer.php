<?php

namespace App\View\Composers;

use App\Models\Event;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

/**
 * Tanda bentrok di antrean izin. Sama seperti dashboard, bentrok yang sudah
 * lewat tidak ditandai.
 */
class PermitListComposer
{
    public function compose(View $view): void
    {
        ['permits' => $permits, 'conflictsByEvent' => $conflictsByEvent] = $view->getData();
        $eventsById = $permits->pluck('event')->keyBy('id_event');

        $view->with('conflictsByEvent', $conflictsByEvent
            ->map(fn (Collection $conflicts, int $eventId): Collection => $conflicts
                ->filter(fn (Event $other): bool => $eventsById[$eventId]->hasUpcomingConflictWith($other))
                ->values())
            ->filter(fn (Collection $conflicts): bool => $conflicts->isNotEmpty()));
    }
}
