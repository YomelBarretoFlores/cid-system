<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Shared\Ui\RecursoPublico;
use Illuminate\Support\Facades\Storage;

final class FutDePortada
{
    public const int MAXIMO_KB = 5120;

    public const array EXTENSIONES = ['application/pdf' => 'pdf'];

    public static function url(?string $ruta): string
    {
        return $ruta === null ? RecursoPublico::url(InformacionDelCentro::FUT) : Storage::disk(FotoDePortada::DISCO)->url($ruta);
    }

    public static function elegido(mixed $valor, ?string $actual): ?string
    {
        return new ArchivoSubido('El FUT', 'un archivo PDF', self::EXTENSIONES, self::MAXIMO_KB)->elegido($valor, $actual);
    }
}
