<?php

namespace App\Http\Controllers\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Membaca filter dari query string. Nilai yang tidak valid diabaikan.
 */
trait ReadsQueryFilters
{
    /**
     * Tanggal yang terbalik ditukar, sehingga rentangnya selalu valid.
     *
     * @return array{?CarbonImmutable, ?CarbonImmutable}
     */
    private function dateRange(Request $request): array
    {
        $from = $this->date($request->query('dari'));
        $until = $this->date($request->query('sampai'));

        return $from !== null && $until !== null && $from->gt($until) ? [$until, $from] : [$from, $until];
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^([1-9]\d{3})-(\d{2})-(\d{2})$/', $value, $parts) !== 1) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $value)
            : null;
    }

    /**
     * Nilai yang tidak ada di pilihan aktif diabaikan.
     *
     * @param  Collection<array-key, string>  $options
     */
    private function selectedOption(mixed $value, Collection $options): ?string
    {
        return is_string($value) && $options->has($value) ? $value : null;
    }
}
