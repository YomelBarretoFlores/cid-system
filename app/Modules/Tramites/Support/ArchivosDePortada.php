<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Modules\Tramites\Data\TextosDeLaPortada;
use App\Modules\Tramites\Models\TextosDePortada;
use App\Shared\Support\Imagenes\ImagenSubida;
use Illuminate\Http\UploadedFile;
use Throwable;

// The uploads of the content form: cover photo, request form and language photos, stored first and dropped if saving fails.
final class ArchivosDePortada
{
    /** @var list<string> */
    private array $nuevos = [];

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<string, mixed>  $limpios
     * @return array<string, mixed> the cleaned columns, with the path of each stored file
     */
    public function guardar(array $datos, array $limpios, TextosDeLaPortada $actuales): array
    {
        try {
            return [
                ...$limpios,
                'foto_portada' => array_key_exists('foto_portada', $datos) ? $this->anotar(FotoDePortada::elegida($datos['foto_portada'], $actuales->fotoPortada), $actuales->fotoPortada) : $actuales->fotoPortada,
                'fut' => array_key_exists('fut', $datos) ? $this->anotar(FutDePortada::elegido($datos['fut'], $actuales->centro->fut), $actuales->centro->fut) : $actuales->centro->fut,
                'idiomas' => $this->idiomas($datos['idiomas'] ?? [], $limpios['idiomas'] ?? null),
            ];
        } catch (Throwable $error) {
            $this->descartar();

            throw $error;
        }
    }

    public function descartar(): void
    {
        ImagenDePortada::borrar($this->nuevos);
    }

    public function esNuevo(string $ruta): bool
    {
        return in_array($ruta, $this->nuevos, true);
    }

    /**
     * @param  array<string, mixed>  $estado
     */
    public static function hayPendientes(array $estado): bool
    {
        $fotos = is_array($estado['idiomas'] ?? null) ? array_column($estado['idiomas'], 'foto_nueva') : [];

        return array_any([$estado['foto_portada'] ?? null, $estado['fut'] ?? null, ...$fotos], fn (mixed $valor): bool => $valor instanceof UploadedFile);
    }

    /**
     * @return list<string> the files a saved row points to
     */
    public static function de(TextosDePortada $textos): array
    {
        return array_values(array_filter([$textos->foto_portada, $textos->fut, ...array_column($textos->idiomas ?? [], 'foto')], is_string(...)));
    }

    /**
     * @param  mixed  $filas  the rows of the form, in the order of the cleaned ones
     * @return list<array<string, mixed>>|null
     */
    private function idiomas(mixed $filas, mixed $limpios): ?array
    {
        $subidas = array_map(fn (mixed $fila): mixed => is_array($fila) ? ($fila['foto_nueva'] ?? null) : null, is_array($filas) ? array_values($filas) : []);
        $subidas = array_filter($subidas, fn (mixed $foto): bool => $foto instanceof UploadedFile);
        $idiomas = is_array($limpios) ? array_values($limpios) : ($subidas === [] ? null : InformacionDelCentro::IDIOMAS);

        foreach ($subidas as $indice => $foto) {
            $ruta = ImagenDePortada::guardar(ImagenSubida::reducir(ImagenDePortada::abrir($foto), 1200, 1200), 'portada/idiomas');
            $idiomas[$indice]['foto'] = $this->anotar($ruta, null);
        }

        return $idiomas === null ? null : array_values($idiomas);
    }

    private function anotar(?string $ruta, ?string $actual): ?string
    {
        if ($ruta !== null && $ruta !== $actual) {
            $this->nuevos[] = $ruta;
        }

        return $ruta;
    }
}
