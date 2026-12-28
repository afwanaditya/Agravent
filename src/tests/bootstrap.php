<?php

use Tests\DatabaseGuard;

require __DIR__.'/../vendor/autoload.php';

/**
 * Membuat database uji jika belum ada, supaya tidak ada langkah manual
 * setelah container db-uji dinyalakan.
 */
(function (): void {
    if (getenv('DB_HOST') !== DatabaseGuard::HOST) {
        fwrite(STDERR, 'TES DIHENTIKAN: DB_HOST untuk tes harus '.DatabaseGuard::HOST.".\n");
        exit(1);
    }

    try {
        $server = new PDO('pgsql:host='.DatabaseGuard::HOST.';dbname=agravent_uji', getenv('DB_USERNAME'), getenv('DB_PASSWORD'));
    } catch (PDOException) {
        fwrite(STDERR, "Database uji tidak dapat dihubungi. Jalankan: docker compose up -d db-uji\n");
        exit(1);
    }

    $existing = $server->query('SELECT datname FROM pg_database')->fetchAll(PDO::FETCH_COLUMN);

    foreach (array_diff([DatabaseGuard::DATABASE, DatabaseGuard::RESTORE_DATABASE], $existing) as $database) {
        $server->exec("CREATE DATABASE {$database}");
    }
})();
