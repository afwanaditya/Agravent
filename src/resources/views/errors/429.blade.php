@php
    $seconds = (int) ($exception->getHeaders()['Retry-After'] ?? 0);
    $wait = match (true) {
        $seconds <= 0 => 'beberapa saat lagi',
        $seconds < 60 => "dalam {$seconds} detik",
        default => 'dalam '.ceil($seconds / 60).' menit',
    };
@endphp

<x-layouts.error code="429" title="Terlalu banyak percobaan">Silakan coba lagi {{ $wait }}.</x-layouts.error>
