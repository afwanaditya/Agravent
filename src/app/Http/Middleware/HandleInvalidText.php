<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * PostgreSQL menolak teks dengan UTF-8 rusak dan memotong teks pada byte nol.
 * Pada URL karakter itu diganti; pada formulir pengguna diminta memperbaikinya.
 */
class HandleInvalidText
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $query = $request->query->all();
        array_walk_recursive($query, function (mixed &$value): void {
            $value = is_string($value) ? str_replace("\0", '', mb_scrub($value)) : $value;
        });
        $request->query->replace($query);

        $errors = [];

        foreach (Arr::dot($request->request->all()) as $field => $value) {
            if (is_string($value) && (! mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0"))) {
                $label = str_replace(['_', '.', 'Password', 'password'], [' ', ' ', 'Kata sandi', 'kata sandi'], Str::ucfirst(mb_scrub((string) $field)));
                $errors[$field] = "{$label} berisi karakter yang tidak valid.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $next($request);
    }
}
