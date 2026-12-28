<?php

/*
|--------------------------------------------------------------------------
| Navigasi per Peran
|--------------------------------------------------------------------------
|
| Kunci array adalah roles.nama_role. Menu dengan 'route' => null tampil
| nonaktif di sidebar; isi dengan nama route setelah modulnya dibuat.
|
*/

return [

    'admin' => [
        'label' => 'Admin',
        'dashboard' => 'admin.dashboard',
        'menu' => [
            ['label' => 'Kelola Akun', 'route' => 'admin.akun.index'],
            ['label' => 'Log Audit', 'route' => 'admin.log.index'],
            ['label' => 'Kelola Panduan', 'route' => 'admin.panduan.index'],
            ['label' => 'Backup & Restore', 'route' => 'admin.backup.index'],
            ['label' => 'Panduan', 'route' => 'panduan.index'],
        ],
    ],

    'kepala_dinas' => [
        'label' => 'Kepala Dinas',
        'dashboard' => 'kepala_dinas.dashboard',
        'menu' => [
            ['label' => 'Kalender Event', 'route' => 'kalender.index'],
            ['label' => 'Persetujuan Izin', 'route' => 'persetujuan.index'],
            ['label' => 'Laporan Dampak', 'route' => 'laporan.index'],
            ['label' => 'Panduan', 'route' => 'panduan.index'],
        ],
    ],

    'staf_dinas' => [
        'label' => 'Staf Dinas',
        'dashboard' => 'staf_dinas.dashboard',
        'menu' => [
            ['label' => 'Kategori Event', 'route' => 'staf_dinas.kategori.index'],
            ['label' => 'Lokasi', 'route' => 'staf_dinas.lokasi.index'],
            ['label' => 'Penyelenggara', 'route' => 'staf_dinas.penyelenggara.index'],
            ['label' => 'Kelola Event', 'route' => 'event.index'],
            ['label' => 'Kalender Event', 'route' => 'kalender.index'],
            ['label' => 'Verifikasi Izin', 'route' => 'verifikasi.index'],
            ['label' => 'Promosi Event', 'route' => 'promosi.index'],
            ['label' => 'Evaluasi Event', 'route' => 'evaluasi.index'],
            ['label' => 'Validasi Evaluasi', 'route' => 'validasi.index'],
            ['label' => 'Laporan Dampak', 'route' => 'laporan.index'],
            ['label' => 'Panduan', 'route' => 'panduan.index'],
        ],
    ],

    'penyelenggara' => [
        'label' => 'Penyelenggara',
        'dashboard' => 'penyelenggara.dashboard',
        'menu' => [
            ['label' => 'Event Saya', 'route' => 'event.index'],
            ['label' => 'Pengajuan Izin', 'route' => 'izin.index'],
            ['label' => 'Evaluasi Event', 'route' => 'evaluasi.index'],
            ['label' => 'Panduan', 'route' => 'panduan.index'],
        ],
    ],

    'masyarakat' => [
        'label' => 'Masyarakat',
        'dashboard' => 'masyarakat.dashboard',
        'menu' => [
            ['label' => 'Jelajahi Event', 'route' => 'beranda'],
            ['label' => 'Panduan', 'route' => 'panduan.index'],
        ],
    ],

];
