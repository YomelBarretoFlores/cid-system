<?php

declare(strict_types=1);

namespace App\Shared\Ui;

// Cloudflare and browsers keep public files for hours, so the address carries a hash of the content and a replaced file shows at once.
final class RecursoPublico
{
    public static function url(string $ruta): string
    {
        $archivo = public_path($ruta);

        return asset($ruta).(is_file($archivo) ? '?v='.hash_file('xxh32', $archivo) : '');
    }
}
