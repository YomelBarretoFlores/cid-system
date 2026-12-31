<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Shared\Ui\RecursoPublico;
use Illuminate\Support\Facades\Storage;

final class FotoDePortada
{
    public const string DISCO = 'public';

    public const int MAXIMO_KB = 5120;

    public const array EXTENSIONES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function url(?string $ruta): string
    {
        return $ruta === null ? RecursoPublico::url('images/portada/portada.webp') : Storage::disk(self::DISCO)->url($ruta);
    }

    public static function elegida(mixed $valor, ?string $actual): ?string
    {
        return new ArchivoSubido('La foto de portada', 'una imagen JPG, PNG o WebP', self::EXTENSIONES, self::MAXIMO_KB)->elegido($valor, $actual);
    }
}
