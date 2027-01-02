<?php

/*
|--------------------------------------------------------------------------
| Navigasi per Peran
|--------------------------------------------------------------------------
|
| Kunci array adalah roles.nama_role. Menu dengan 'route' => null tampil
| nonaktif di sidebar; isi dengan nama route setelah modulnya dibuat.
| 'grup' adalah label kelompok menu di x-staff.sidebar; null berarti tanpa
| label, sejajar dengan Beranda. Urutan menu mengikuti urutan di sini.
| 'aktif' adalah pola nama route tambahan yang ikut menandai menu sebagai
| aktif, selain route di dalam modulnya sendiri.
|
*/

return [

    'admin' => [
        'label' => 'Admin',
        'dashboard' => 'admin.dashboard',
        'menu' => [
            ['label' => 'Kelola akun', 'route' => 'admin.akun.index', 'grup' => 'Sistem'],
            ['label' => 'Log audit', 'route' => 'admin.log.index', 'grup' => 'Sistem'],
            ['label' => 'Kelola panduan', 'route' => 'admin.panduan.index', 'grup' => 'Sistem'],
            ['label' => 'Backup & restore', 'route' => 'admin.backup.index', 'grup' => 'Sistem'],
            ['label' => 'Panduan', 'route' => 'panduan.index', 'grup' => 'Bantuan'],
        ],
    ],

    'kepala_dinas' => [
        'label' => 'Kepala Dinas',
        'dashboard' => 'kepala_dinas.dashboard',
        'menu' => [
            ['label' => 'Kalender event', 'route' => 'kalender.index', 'grup' => null, 'aktif' => ['event.show']],
            ['label' => 'Persetujuan izin', 'route' => 'persetujuan.index', 'grup' => 'Perizinan', 'aktif' => ['izin.show']],
            ['label' => 'Laporan dampak', 'route' => 'laporan.index', 'grup' => 'Evaluasi'],
            ['label' => 'Panduan', 'route' => 'panduan.index', 'grup' => 'Bantuan'],
        ],
    ],

    'staf_dinas' => [
        'label' => 'Staf Dinas',
        'dashboard' => 'staf_dinas.dashboard',
        'menu' => [
            ['label' => 'Kalender event', 'route' => 'kalender.index', 'grup' => null],
            ['label' => 'Verifikasi izin', 'route' => 'verifikasi.index', 'grup' => 'Perizinan', 'aktif' => ['izin.show']],
            ['label' => 'Kelola event', 'route' => 'event.index', 'grup' => 'Perizinan'],
            ['label' => 'Promosi event', 'route' => 'promosi.index', 'grup' => 'Perizinan'],
            ['label' => 'Evaluasi event', 'route' => 'evaluasi.index', 'grup' => 'Evaluasi'],
            ['label' => 'Validasi evaluasi', 'route' => 'validasi.index', 'grup' => 'Evaluasi'],
            ['label' => 'Laporan dampak', 'route' => 'laporan.index', 'grup' => 'Evaluasi'],
            ['label' => 'Kategori event', 'route' => 'staf_dinas.kategori.index', 'grup' => 'Data master'],
            ['label' => 'Lokasi', 'route' => 'staf_dinas.lokasi.index', 'grup' => 'Data master'],
            ['label' => 'Penyelenggara', 'route' => 'staf_dinas.penyelenggara.index', 'grup' => 'Data master'],
            ['label' => 'Panduan', 'route' => 'panduan.index', 'grup' => 'Bantuan'],
        ],
    ],

    'penyelenggara' => [
        'label' => 'Penyelenggara',
        'dashboard' => 'penyelenggara.dashboard',
        'menu' => [
            ['label' => 'Event saya', 'route' => 'event.index', 'grup' => 'Perizinan'],
            ['label' => 'Pengajuan izin', 'route' => 'izin.index', 'grup' => 'Perizinan'],
            ['label' => 'Evaluasi event', 'route' => 'evaluasi.index', 'grup' => 'Evaluasi'],
            ['label' => 'Panduan', 'route' => 'panduan.index', 'grup' => 'Bantuan'],
        ],
    ],

    'masyarakat' => [
        'label' => 'Masyarakat',
        'dashboard' => 'masyarakat.dashboard',
        'menu' => [
            ['label' => 'Jelajahi event', 'route' => 'beranda', 'grup' => null],
            ['label' => 'Panduan', 'route' => 'panduan.index', 'grup' => 'Bantuan'],
        ],
    ],

];
