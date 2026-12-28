<?php

namespace App\Http\Controllers\Concerns;

use Carbon\CarbonImmutable;

trait ResolvesRequestedMonth
{
    /**
     * Tanggal 1 dari bulan berformat YYYY-MM; nilai lain menjadi bulan ini.
     */
    private function requestedMonth(mixed $value): CarbonImmutable
    {
        if (is_string($value) && preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/', $value) === 1) {
            return CarbonImmutable::createFromFormat('!Y-m', $value);
        }

        return CarbonImmutable::parse(CarbonImmutable::now('Asia/Jakarta')->format('Y-m-01'));
    }
}
