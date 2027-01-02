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
        return $this->validMonth($value)
            ?? CarbonImmutable::parse(CarbonImmutable::now('Asia/Jakarta')->format('Y-m-01'));
    }

    /**
     * Tanggal 1 dari bulan berformat YYYY-MM, atau null jika nilainya tidak valid.
     */
    private function validMonth(mixed $value): ?CarbonImmutable
    {
        return is_string($value) && preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/', $value) === 1
            ? CarbonImmutable::createFromFormat('!Y-m', $value)
            : null;
    }
}
