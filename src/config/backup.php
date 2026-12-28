<?php

return [

    // Dimatikan di server tanpa pg_dump dan penyimpanan tetap, misalnya Vercel.
    'enabled' => (bool) env('BACKUP_ENABLED', true),

    // Folder arsip; di Docker berupa volume backup_data yang terpisah dari folder aplikasi.
    'path' => env('BACKUP_PATH', '/backups'),

    // Jumlah arsip terbaru yang disimpan.
    'keep' => 7,

    // Backup susulan dibuat jika arsip terbaru lebih tua dari ini (RPO 24 jam).
    'max_age_minutes' => 23 * 60 + 35,

    // Batas waktu pg_dump dan pg_restore dalam detik (RTO 4 jam).
    'timeout' => 4 * 60 * 60,

    // Tabel yang ditampilkan pada hasil verifikasi; tabel lain tetap ikut dibandingkan.
    'main_tables' => ['users', 'organizers', 'events', 'permit_applications', 'permit_documents', 'event_evaluations', 'audit_logs'],

];
