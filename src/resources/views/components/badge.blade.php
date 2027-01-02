{{--
    "status" memakai nilai dari database, ditambah "jadwal_berubah" (lihat Event::hasChangedSchedule()).
    Teks bawaan dapat diganti lewat slot.
--}}
@props(['status'])

@php
    [$label, $color] = match ($status) {
        'diajukan' => ['Diajukan', 'bg-success-soft text-primary'],
        'verifikasi' => ['Sedang diverifikasi', 'bg-success-soft text-primary'],
        'menunggu_keputusan' => ['Menunggu keputusan', 'bg-success-soft text-primary'],
        'menunggu_validasi' => ['Menunggu validasi', 'bg-success-soft text-primary'],
        'menunggu' => ['Menunggu', 'bg-success-soft text-primary'],
        'belum_terverifikasi' => ['Belum terverifikasi', 'bg-success-soft text-primary'],
        'perlu_revisi' => ['Perlu revisi', 'bg-accent text-ink'],
        'revisi' => ['Perlu revisi', 'bg-accent text-ink'],
        'disetujui' => ['Disetujui', 'bg-primary text-white'],
        'tervalidasi' => ['Tervalidasi', 'bg-primary text-white'],
        'terverifikasi' => ['Terverifikasi', 'bg-primary text-white'],
        'valid' => ['Valid', 'bg-primary text-white'],
        'terpublikasi' => ['Terpublikasi', 'bg-ink text-cream'],
        'tayang' => ['Tayang', 'bg-ink text-cream'],
        'jadwal_berubah' => ['Jadwal berubah', 'bg-warning-soft text-ink'],
        'dibatalkan' => ['Dibatalkan', 'bg-danger-soft text-danger-text'],
        'ditolak' => ['Ditolak', 'bg-danger-soft text-danger-text'],
        'draft', 'draf' => ['Draf', 'bg-line text-body'],
        'diarsipkan' => ['Diarsipkan', 'bg-line text-body'],
        'nonaktif' => ['Nonaktif', 'bg-line text-body'],
        default => [Str::headline($status), 'bg-line text-body'],
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full px-3 py-1 text-[13px] leading-5 font-semibold whitespace-nowrap', $color]) }}>{{ $slot->isEmpty() ? $label : $slot }}</span>
