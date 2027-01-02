<?php

/*
|--------------------------------------------------------------------------
| Navigasi per Peran
|--------------------------------------------------------------------------
|
| Kunci array adalah roles.nama_role. Menu dengan 'route' => null tampil
| nonaktif di sidebar; isi dengan nama route setelah modulnya dibuat.
| 'grup' adalah label kelompok menu di x-staff.sidebar.
|
*/

return [

    'admin' => [
        'label' => 'Admin',
        'dashboard' => 'admin.dashboard',
        'menu' => [
            ['label' => 'Kelola Akun', 'route' => 'admin.akun.index', 'grup' => 'Sistem'],
            ['label' => 'Log Audit', 'route' => 'admin.log.index', 'grup' => 'Sistem'],
            ['label' => 'Kelola Panduan', 'route' => 'admin.panduan.index', 'grup' => 'Sistem'],
            ['label' => 'Backup & Restore', 'route' => 'admin.backup.index', 'grup' => 'Sistem'],
            ['label' => 'Panduan', 'route' => 'panduan.index', 'grup' => 'Bantuan'],
        ],
    ],

    'kepala_dinas' => [
        'label' => 'Kepala Dinas',
        'dashboard' => 'kepala_dinas.dashboard',
        'menu' => [
            ['label' => 'Kalender Event', 'route' => 'kalender.index', 'grup' => 'Event'],
            ['label' => 'Persetujuan Izin', 'route' => 'persetujuan.index', 'grup' => 'Perizinan'],
            ['label' => 'Laporan Dampak', 'route' => 'laporan.index', 'grup' => 'Evaluasi & laporan'],
            ['label' => 'Panduan', 'route' => 'panduan.index', 'grup' => 'Bantuan'],
        ],
    ],

    'staf_dinas' => [
        'label' => 'Staf Dinas',
        'dashboard' => 'staf_dinas.dashboard',
        'menu' => [
            ['label' => 'Kategori Event', 'route' => 'staf_dinas.kategori.index', 'grup' => 'Data master'],
            ['label' => 'Lokasi', 'route' => 'staf_dinas.lokasi.index', 'grup' => 'Data master'],
            ['label' => 'Penyelenggara', 'route' => 'staf_dinas.penyelenggara.index', 'grup' => 'Data master'],
            ['label' => 'Kelola Event', 'route' => 'event.index', 'grup' => 'Event'],
            ['label' => 'Kalender Event', 'route' => 'kalender.index', 'grup' => 'Event'],
            ['label' => 'Verifikasi Izin', 'route' => 'verifikasi.index', 'grup' => 'Perizinan'],
            ['label' => 'Promosi Event', 'route' => 'promosi.index', 'grup' => 'Event'],
            ['label' => 'Evaluasi Event', 'route' => 'evaluasi.index', 'grup' => 'Evaluasi & laporan'],
            ['label' => 'Validasi Evaluasi', 'route' => 'validasi.index', 'grup' => 'Evaluasi & laporan'],
            ['label' => 'Laporan Dampak', 'route' => 'laporan.index', 'grup' => 'Evaluasi & laporan'],
            ['label' => 'Panduan', 'route' => 'panduan.index', 'grup' => 'Bantuan'],
        ],
    ],

    'penyelenggara' => [
        'label' => 'Penyelenggara',
        'dashboard' => 'penyelenggara.dashboard',
        'menu' => [
            ['label' => 'Event Saya', 'route' => 'event.index', 'grup' => 'Event'],
            ['label' => 'Pengajuan Izin', 'route' => 'izin.index', 'grup' => 'Perizinan'],
            ['label' => 'Evaluasi Event', 'route' => 'evaluasi.index', 'grup' => 'Evaluasi & laporan'],
            ['label' => 'Panduan', 'route' => 'panduan.index', 'grup' => 'Bantuan'],
        ],
    ],

    'masyarakat' => [
        'label' => 'Masyarakat',
        'dashboard' => 'masyarakat.dashboard',
        'menu' => [
            ['label' => 'Jelajahi Event', 'route' => 'beranda', 'grup' => 'Event'],
            ['label' => 'Panduan', 'route' => 'panduan.index', 'grup' => 'Bantuan'],
        ],
    ],

];
