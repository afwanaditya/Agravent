{{--
    "status" memakai nilai dari database, ditambah "jadwal_berubah" (lihat Event::displayStatus())
    dan "belum_dibuat" untuk event tanpa materi promosi.
    Teks bawaan dapat diganti lewat slot.
--}}
@props(['status'])

@php
    [$label, $color] = match ($status) {
        'diajukan' => ['Diajukan', 'bg-success-soft text-primary'],
        'verifikasi' => ['Sedang diverifikasi', 'bg-white text-primary inset-ring-2 inset-ring-primary'],
        'menunggu_keputusan' => ['Menunggu keputusan', 'bg-primary-deep text-white'],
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
        'tayang' => ['Tayang', 'bg-primary text-white'],
        'jadwal_berubah' => ['Jadwal berubah', 'bg-warning-soft text-ink'],
        'dibatalkan' => ['Dibatalkan', 'bg-danger-soft text-danger-text'],
        'ditolak' => ['Ditolak', 'bg-danger-soft text-danger-text'],
        'draft', 'draf' => ['Draf', 'bg-line text-body'],
        'diarsipkan' => ['Diarsipkan', 'bg-day text-body'],
        'belum_dibuat' => ['Belum dibuat', 'bg-accent text-ink'],
        'nonaktif' => ['Nonaktif', 'bg-line text-body'],
        default => [Str::headline($status), 'bg-line text-body'],
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full px-3 py-1 text-[13px] leading-5 font-semibold whitespace-nowrap', $color]) }}>{{ $slot->isEmpty() ? $label : $slot }}</span>
