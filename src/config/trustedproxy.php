<?php

return [

    // Isi '*' hanya jika aplikasi selalu diakses lewat proxy, misalnya di Vercel.
    // Tanpa proxy, header X-Forwarded-* dapat dipalsukan sehingga harus diabaikan.
    'proxies' => env('TRUSTED_PROXIES'),

];
