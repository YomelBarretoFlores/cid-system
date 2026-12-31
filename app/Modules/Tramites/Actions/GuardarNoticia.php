<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Actions;

use App\Modules\Tramites\Enums\PermisoTramite;
use App\Modules\Tramites\Models\Noticia;
use App\Modules\Tramites\Support\AfichesDeNoticia;
use App\Modules\Tramites\Support\ImagenDePortada;
use App\Modules\Tramites\Support\LimpiezaDeNoticia;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Database\Transaccion;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final readonly class GuardarNoticia
{
    // The prefix keeps an address from repeating the anchor of a section of the page.
    private const string PREFIJO = 'noticia-';

    public static function puedeGuardar(User $usuario): bool
    {
        return $usuario->canAny([PermisoTramite::Publicar->value, PermisoTramite::Configurar->value]);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function __invoke(?int $noticiaId, array $datos, User $usuario): Noticia
    {
        throw_unless(self::puedeGuardar($usuario), AuthorizationException::class);
        $limpios = LimpiezaDeNoticia::de($datos);
        $recibidos = AfichesDeNoticia::recibir($datos['afiches'] ?? []);
        $nuevos = AfichesDeNoticia::nuevos($recibidos);

        try {
            [$noticia, $sobrantes] = Transaccion::ejecutar(function () use ($noticiaId, $limpios, $recibidos): array {
                $noticia = $noticiaId === null ? new Noticia(['codigo' => $this->codigoLibre($limpios['titulo'])]) : Noticia::query()->whereKey($noticiaId)->lockForUpdate()->firstOrFail();
                $anteriores = AfichesDeNoticia::archivos($noticia->afiches);
                $afiches = AfichesDeNoticia::resolver($recibidos, $noticia->afiches);
                $noticia->fill([...$limpios, 'afiches' => $afiches])->save();

                return [$noticia, array_values(array_diff($anteriores, AfichesDeNoticia::archivos($afiches)))];
            });
        } catch (Throwable $error) {
            ImagenDePortada::borrar($nuevos);

            throw $error;
        }

        // Both run against the caller's transaction when there is one; afterCommit runs at once otherwise.
        DB::afterRollBack(fn () => ImagenDePortada::borrar($nuevos));
        DB::afterCommit(fn () => ImagenDePortada::borrar($sobrantes));

        return $noticia;
    }

    // Two news created at the same moment with one title: the lock makes the second one see the first.
    private function codigoLibre(string $titulo): string
    {
        DB::select("SELECT pg_advisory_xact_lock(hashtext('tra_noticias_codigo'))");
        $base = rtrim(self::PREFIJO.mb_substr(Str::slug($titulo), 0, 60), '-');
        $codigo = $base;

        for ($sufijo = 2; Noticia::query()->where('codigo', $codigo)->exists(); $sufijo++) {
            $codigo = "{$base}-{$sufijo}";
        }

        return $codigo;
    }
}
