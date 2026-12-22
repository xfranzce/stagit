<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;

/** 301 redirects from the old stagit.ie URLs to their new addresses (database/seeders/data/redirects.json). */
class Redirects
{
    private static ?array $map = null;

    public static function to(string $path): ?RedirectResponse
    {
        self::$map ??= is_file($f = database_path('seeders/data/redirects.json')) ? (json_decode(file_get_contents($f), true) ?: []) : [];
        $target = self::$map['/'.trim($path, '/').'/'] ?? null;

        return $target ? redirect($target, 301) : null;
    }
}
