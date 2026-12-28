<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Session\Session;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\CookieSessionHandler;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser membuang cookie di atas 4096 byte. Dengan SESSION_DRIVER=cookie, isian formulir yang
 * panjang akan membuat pesan validasi ikut hilang, jadi isian terpanjang dikeluarkan dari sesi.
 */
class LimitCookieSessionSize
{
    /** Batas browser 4096 byte, dikurangi ruang untuk URL halaman terakhir yang dicatat belakangan. */
    private const MAX_BYTES = 3800;

    /** Setiap percobaan mengenkripsi ulang sesi, jadi jumlahnya dibatasi. */
    private const MAX_DROPPED = 20;

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->hasSession() && $request->session()->getHandler() instanceof CookieSessionHandler) {
            $this->shrink($request->session());
        }

        return $response;
    }

    private function shrink(Session $session): void
    {
        if ($this->cookieSize($session) <= self::MAX_BYTES) {
            return;
        }

        $error = $session->get('error');
        $input = Arr::dot($session->get('_old_input', []));
        $lengths = array_map(fn (mixed $value): int => is_string($value) ? strlen($value) : 0, $input);
        arsort($lengths);
        $dropped = [];

        foreach (array_slice(array_keys($lengths), 0, self::MAX_DROPPED) as $field) {
            unset($input[$field]);
            $dropped[] = Str::ucfirst(str_replace(['_', '.'], ' ', Str::limit((string) $field, 40)));
            $names = implode(', ', array_slice($dropped, 0, 5)).(count($dropped) > 5 ? ', dan lainnya' : '');

            $session->flash('_old_input', Arr::undot($input));
            $session->flash('error', trim("{$error} Isian berikut terlalu panjang untuk ditampilkan kembali: {$names}. Isi ulang sebelum mengirim."));

            if ($this->cookieSize($session) <= self::MAX_BYTES) {
                return;
            }
        }

        $session->forget(['errors', '_old_input', 'url.intended']);
        $session->flash('error', 'Data yang dikirim tidak valid dan terlalu panjang untuk ditampilkan kembali. Periksa isian lalu coba lagi.');
    }

    /**
     * Ukuran cookie setelah sesi disimpan, dienkripsi, dan ditulis ke header.
     */
    private function cookieSize(Session $session): int
    {
        $handler = new ArraySessionHandler(1);
        $copy = clone $session;
        $copy->setHandler($handler);
        $copy->save();

        $name = $session->getId();
        $value = json_encode(['data' => $handler->read($name), 'expires' => time()]);
        $encrypted = Crypt::encrypt(CookieValuePrefix::create($name, Crypt::getKey()).$value, false);

        return strlen($name) + strlen(rawurlencode($encrypted));
    }
}
