<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use Illuminate\Support\Str;

final class IdiomasAnunciados
{
    /**
     * The center may register a language under a longer or shorter name ("Quechua", "Inglés británico"), so the first word decides.
     *
     * @template T of array{nombre: string}
     *
     * @param  list<T>  $anunciados
     * @return T|null
     */
    public static function buscar(array $anunciados, string $nombre): ?array
    {
        return array_find($anunciados, fn (array $idioma): bool => self::raiz($idioma['nombre']) === self::raiz($nombre));
    }

    public static function raiz(string $nombre): string
    {
        return Str::lower(Str::before(Str::ascii($nombre).' ', ' '));
    }
}
