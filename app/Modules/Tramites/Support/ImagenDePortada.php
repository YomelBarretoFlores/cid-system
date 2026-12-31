<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use App\Shared\Support\Imagenes\ImagenSubida;
use App\Shared\Ui\RecursoPublico;
use finfo;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// The pictures staff upload to the home page: re-encoded, light enough for a phone and stored apart from the ones shipped with the system.
final class ImagenDePortada
{
    public const int MAXIMO_KB = FotoDePortada::MAXIMO_KB;

    private const string INCLUIDAS = 'images/';

    private const int CALIDAD = 82;

    public static function url(string $ruta): string
    {
        return self::esIncluida($ruta) ? RecursoPublico::url($ruta) : Storage::disk(FotoDePortada::DISCO)->url($ruta);
    }

    public static function esIncluida(string $ruta): bool
    {
        return str_starts_with($ruta, self::INCLUIDAS);
    }

    public static function abrir(UploadedFile $archivo): GdImage
    {
        $tipo = (string) new finfo(FILEINFO_MIME_TYPE)->file($archivo->getRealPath());
        throw_unless(array_key_exists($tipo, FotoDePortada::EXTENSIONES), ReglaDeNegocioIncumplida::class, 'Cada imagen debe ser JPG, PNG o WebP.');
        throw_if(($archivo->getSize() ?: 0) > self::MAXIMO_KB * 1024, ReglaDeNegocioIncumplida::class, 'Cada imagen debe pesar hasta '.(self::MAXIMO_KB / 1024).' MB.');

        return ImagenSubida::abrir($archivo->getRealPath(), $tipo, 'No pudimos leer una de las imágenes. Prueba con otro archivo JPG, PNG o WebP.');
    }

    public static function guardar(GdImage $imagen, string $carpeta): string
    {
        ob_start();
        $escrita = imagewebp($imagen, null, self::CALIDAD);
        $bytes = (string) ob_get_clean();
        $ruta = $carpeta.'/'.Str::ulid().'.webp';
        throw_unless($escrita && $bytes !== '' && Storage::disk(FotoDePortada::DISCO)->put($ruta, $bytes), ReglaDeNegocioIncumplida::class, 'No pudimos guardar la imagen. Inténtalo de nuevo.');

        return $ruta;
    }

    /**
     * The pictures shipped with the system stay: another version of the page may still show them.
     *
     * @param  array<int, string>  $rutas
     */
    public static function borrar(array $rutas): void
    {
        $subidas = array_values(array_filter($rutas, fn (string $ruta): bool => ! self::esIncluida($ruta)));

        if ($subidas !== []) {
            Storage::disk(FotoDePortada::DISCO)->delete($subidas);
        }
    }
}
