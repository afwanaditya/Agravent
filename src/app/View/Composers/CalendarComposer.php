<?php

namespace App\View\Composers;

use App\Models\Event;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

/**
 * Pasangan event yang bentrok pada bulan yang ditampilkan kalender internal.
 */
class CalendarComposer
{
    public function compose(View $view): void
    {
        ['events' => $events, 'month' => $month] = $view->getData();

        $conflicts = Event::conflictPairs($events)
            ->filter(fn (array $pair): bool => $pair['start']->lte($month->endOfMonth()) && $pair['end']->gte($month))
            ->values();

        (new Collection([...$events, ...$conflicts->pluck('events')->flatten()]))->loadMissing('permitApplications');

        $view->with('conflicts', $conflicts);
    }
}
