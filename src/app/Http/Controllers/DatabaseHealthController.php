<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Pemeriksaan koneksi database untuk monitoring. Penyebab kegagalan tidak ditampilkan.
 */
class DatabaseHealthController extends Controller
{
    public function __invoke(): Response
    {
        try {
            DB::select('select 1');
        } catch (Throwable) {
            return response('GAGAL', 503)->header('Content-Type', 'text/plain');
        }

        return response('OK')->header('Content-Type', 'text/plain');
    }
}
