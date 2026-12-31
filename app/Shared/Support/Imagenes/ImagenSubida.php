<?php

declare(strict_types=1);

namespace App\Shared\Support\Imagenes;

use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use GdImage;

// Opens an uploaded picture upright, so re-encoding it leaves its metadata (GPS, device) behind (Ley 29733).
final class ImagenSubida
{
    private const int ORIENTACION = 0x0112;

    // A small file can hold a huge picture; GD needs about four bytes per pixel to open it.
    private const int MAXIMO_DE_PIXELES = 25_000_000;

    public static function abrir(string $ruta, string $tipo, string $ilegible): GdImage
    {
        $bytes = (string) file_get_contents($ruta);
        [$ancho, $alto] = @getimagesizefromstring($bytes) ?: [0, 0];
        throw_if($ancho * $alto > self::MAXIMO_DE_PIXELES, ReglaDeNegocioIncumplida::class, 'La imagen es demasiado grande. Redúcela a 5000 píxeles por lado o menos.');
        $imagen = @imagecreatefromstring($bytes);
        throw_unless($imagen instanceof GdImage, ReglaDeNegocioIncumplida::class, $ilegible);
        imagepalettetotruecolor($imagen);

        return $tipo === 'image/jpeg' ? self::enderezar($imagen, self::orientacion($bytes)) : $imagen;
    }

    public static function reducir(GdImage $imagen, int $anchoMaximo, int $altoMaximo): GdImage
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $escala = min($anchoMaximo / $ancho, $altoMaximo / $alto);

        if ($escala >= 1) {
            return $imagen;
        }

        $reducida = imagescale($imagen, max(1, (int) round($ancho * $escala)), max(1, (int) round($alto * $escala)), IMG_BILINEAR_FIXED);

        return $reducida === false ? $imagen : $reducida;
    }

    private static function enderezar(GdImage $imagen, int $orientacion): GdImage
    {
        $girada = match ($orientacion) {
            3 => imagerotate($imagen, 180, 0),
            5, 6 => imagerotate($imagen, 270, 0),
            7, 8 => imagerotate($imagen, 90, 0),
            default => $imagen,
        };
        $girada = $girada === false ? $imagen : $girada;

        if (in_array($orientacion, [2, 5, 7], true)) {
            imageflip($girada, IMG_FLIP_HORIZONTAL);
        }

        if ($orientacion === 4) {
            imageflip($girada, IMG_FLIP_VERTICAL);
        }

        return $girada;
    }

    // Reads the EXIF orientation tag straight from the JPEG segments: the exif extension is not installed in production.
    private static function orientacion(string $jpeg): int
    {
        $posicion = 2;
        $largo = strlen($jpeg);

        while ($posicion + 4 <= $largo && $jpeg[$posicion] === "\xFF") {
            $marcador = ord($jpeg[$posicion + 1]);
            $tamano = self::numero('n', $jpeg, $posicion + 2, 2);

            if ($marcador === 0xDA) {
                return 1;
            }

            if ($marcador === 0xE1 && substr($jpeg, $posicion + 4, 6) === "Exif\0\0") {
                return self::orientacionTiff(substr($jpeg, $posicion + 10, $tamano - 8));
            }

            $posicion += 2 + $tamano;
        }

        return 1;
    }

    private static function orientacionTiff(string $tiff): int
    {
        $corto = str_starts_with($tiff, 'MM') ? 'n' : 'v';
        $largo = $corto === 'n' ? 'N' : 'V';
        $ifd = self::numero($largo, $tiff, 4, 4);
        $entradas = self::numero($corto, $tiff, $ifd, 2);

        for ($i = 0; $i < $entradas; $i++) {
            $entrada = $ifd + 2 + $i * 12;

            if (self::numero($corto, $tiff, $entrada, 2) === self::ORIENTACION) {
                return self::numero($corto, $tiff, $entrada + 8, 2) ?: 1;
            }
        }

        return 1;
    }

    // A truncated or malformed block reads as 0 instead of failing the upload.
    private static function numero(string $formato, string $bytes, int $posicion, int $tamano): int
    {
        $trozo = substr($bytes, $posicion, $tamano);

        if ($posicion < 0 || strlen($trozo) < $tamano) {
            return 0;
        }

        return (int) (unpack($formato, $trozo)[1] ?? 0);
    }
}
