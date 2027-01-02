<?php

namespace App\View\Composers;

use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * Poster untuk kolase halaman login. Hanya membaca data.
 */
class LoginComposer
{
    private const COLLAGE_SIZE = 2;

    public function compose(View $view): void
    {
        $view->with('collageEvents', Event::query()
            ->where('status_event', Event::STATUS_PUBLISHED)
            ->whereHas('promotion', fn (Builder $query) => $query->withLivePoster())
            ->with('promotion')
            ->upcomingFirst()
            ->limit(self::COLLAGE_SIZE)
            ->get());
    }
}
