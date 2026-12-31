<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use App\Shared\Support\Imagenes\ImagenSubida;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * The flyers of a news item: each row of the form brings a new picture or names one the item already has.
 *
 * @phpstan-type Afiche array{archivo: string, miniatura: string, ancho: int, alto: int, descripcion: string}
 */
final class AfichesDeNoticia
{
    public const int MAXIMO = 12;

    private const string CARPETA = 'noticias';

    /**
     * Stores the new pictures; a row that keeps its picture is left for resolver(), under the lock.
     *
     * @return list<Afiche|array{archivo: string, descripcion: string}>
     */
    public static function recibir(mixed $filas): array
    {
        $filas = is_array($filas) ? array_values($filas) : [];
        throw_if(count($filas) > self::MAXIMO, ReglaDeNegocioIncumplida::class, 'Registra hasta '.self::MAXIMO.' afiches por noticia.');
        $recibidos = [];

        try {
            foreach ($filas as $fila) {
                $recibidos[] = self::fila(is_array($fila) ? $fila : []);
            }
        } catch (Throwable $error) {
            ImagenDePortada::borrar(self::nuevos($recibidos));

            throw $error;
        }

        return $recibidos;
    }

    /**
     * @param  list<Afiche|array{archivo: string, descripcion: string}>  $recibidos
     * @param  list<Afiche>  $actuales
     * @return list<Afiche>
     */
    public static function resolver(array $recibidos, array $actuales): array
    {
        $porArchivo = array_column($actuales, null, 'archivo');

        return array_map(function (array $recibido) use ($porArchivo): array {
            if (isset($recibido['miniatura'], $recibido['ancho'], $recibido['alto'])) {
                return $recibido;
            }

            $actual = $porArchivo[$recibido['archivo']] ?? null;
            throw_if($actual === null, ReglaDeNegocioIncumplida::class, 'Uno de los afiches ya no pertenece a la noticia. Vuelve a abrirla e inténtalo de nuevo.');

            return [...$actual, 'descripcion' => $recibido['descripcion']];
        }, $recibidos);
    }

    /**
     * @param  array<int, array<string, mixed>>  $recibidos
     * @return list<string> the files stored by recibir()
     */
    public static function nuevos(array $recibidos): array
    {
        return self::archivos(array_filter($recibidos, fn (array $afiche): bool => isset($afiche['miniatura'])));
    }

    /**
     * @param  array<int, array<string, mixed>>  $afiches
     * @return list<string>
     */
    public static function archivos(array $afiches): array
    {
        return [...array_values(array_filter(array_column($afiches, 'archivo'), is_string(...))), ...array_values(array_filter(array_column($afiches, 'miniatura'), is_string(...)))];
    }

    /**
     * @param  array<mixed>  $fila
     * @return Afiche|array{archivo: string, descripcion: string}
     */
    private static function fila(array $fila): array
    {
        $descripcion = trim(is_string($fila['descripcion'] ?? null) ? $fila['descripcion'] : '');
        throw_if($descripcion === '' || mb_strlen($descripcion) > 200, ReglaDeNegocioIncumplida::class, 'Describe cada afiche, hasta 200 caracteres.');

        if (($fila['imagen'] ?? null) instanceof UploadedFile) {
            return self::guardar($fila['imagen'], $descripcion);
        }

        $archivo = $fila['archivo'] ?? null;
        throw_unless(is_string($archivo) && $archivo !== '', ReglaDeNegocioIncumplida::class, 'Sube la imagen de cada afiche.');

        return ['archivo' => $archivo, 'descripcion' => $descripcion];
    }

    /**
     * @return Afiche
     */
    private static function guardar(UploadedFile $archivo, string $descripcion): array
    {
        $imagen = ImagenDePortada::abrir($archivo);
        $miniatura = ImagenSubida::reducir($imagen, 600, 1200);

        return [
            'archivo' => ImagenDePortada::guardar(ImagenSubida::reducir($imagen, 1600, 2000), self::CARPETA),
            'miniatura' => ImagenDePortada::guardar($miniatura, self::CARPETA),
            'ancho' => imagesx($miniatura),
            'alto' => imagesy($miniatura),
            'descripcion' => $descripcion,
        ];
    }
}
