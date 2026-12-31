<?php

declare(strict_types=1);

namespace App\Modules\Personas\Support;

use App\Shared\Support\Imagenes\ImagenSubida;
use GdImage;

// Re-encodes a profile photo so no metadata (GPS, device) survives (Ley 29733), upright and at most LADO_MAXIMO pixels.
final class FotoNormalizada
{
    public const int LADO_MAXIMO = 800;

    public static function desde(string $ruta, string $tipo): string
    {
        $imagen = ImagenSubida::abrir($ruta, $tipo, 'No pudimos leer tu fotografía. Prueba con otra imagen JPG o PNG.');

        return self::codificar(ImagenSubida::reducir($imagen, self::LADO_MAXIMO, self::LADO_MAXIMO), $tipo);
    }

    private static function codificar(GdImage $imagen, string $tipo): string
    {
        ob_start();

        if ($tipo === 'image/png') {
            imagealphablending($imagen, false);
            imagesavealpha($imagen, true);
            imagepng($imagen, null, 6);
        } else {
            imagejpeg($imagen, null, 85);
        }

        return (string) ob_get_clean();
    }
}
