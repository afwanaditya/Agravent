<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Event;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Susunan kalender bulanan portal, dipakai beranda dan kalender lengkap.
 */
trait BuildsMonthCalendar
{
    /**
     * Hari pertama dan terakhir yang terlihat di kalender, termasuk hari bulan tetangga.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function calendarRange(CarbonImmutable $month): array
    {
        return [
            $month->startOfWeek(CarbonInterface::MONDAY),
            $month->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY),
        ];
    }

    /**
     * Hari per minggu beserta kolom awal (1 = Senin) dan panjang bilah tiap event.
     *
     * @param  Collection<int, Event>  $events
     * @return array<int, array{days: array<int, CarbonImmutable>, bars: array<int, array{event: Event, column: int, span: int}>}>
     */
    private function weeks(Collection $events, CarbonImmutable $month): array
    {
        [$firstDay, $lastDay] = $this->calendarRange($month);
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
