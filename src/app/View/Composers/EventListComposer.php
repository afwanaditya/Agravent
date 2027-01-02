<?php

namespace App\View\Composers;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tanda bentrok di daftar event, hanya untuk yang boleh melihatnya. Sama
 * seperti dashboard, bentrok yang sudah lewat tidak ditandai.
 */
class EventListComposer
{
    public function compose(View $view): void
    {
        $today = CarbonImmutable::parse(now('Asia/Jakarta')->toDateString());
        $events = $view->getData()['events']->getCollection()
            ->filter(fn (Event $event): bool => Gate::allows('viewConflicts', $event));

        $view->with('conflictingIds', Event::conflictPairs($events)
            ->filter(fn (array $pair): bool => $pair['end']->gte($today))
            ->flatMap(fn (array $pair): array => [$pair['events'][0]->id_event, $pair['events'][1]->id_event])
            ->unique()
            ->all());
    }
}
