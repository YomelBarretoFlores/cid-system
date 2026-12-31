<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Actions;

use App\Modules\Tramites\Enums\PermisoTramite;
use App\Modules\Tramites\Models\TextosDePortada;
use App\Modules\Tramites\Support\ArchivosDePortada;
use App\Modules\Tramites\Support\ImagenDePortada;
use App\Modules\Tramites\Support\LimpiezaDeTextosDePortada;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class GuardarTextosDePortada
{
    public function __construct(private ConsultarTextosDePortada $consultar) {}

    public static function puedeGuardar(User $usuario): bool
    {
        return $usuario->can(PermisoTramite::Configurar->value);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    public function __invoke(array $datos, User $usuario): TextosDePortada
    {
        throw_unless(self::puedeGuardar($usuario), AuthorizationException::class);
        $actuales = ($this->consultar)();
        $archivos = new ArchivosDePortada;
        $columnas = $archivos->guardar($datos, new LimpiezaDeTextosDePortada($actuales)->todo($datos), $actuales);

        try {
            [$textos, $sobrantes] = Transaccion::ejecutar(fn (): array => $this->guardar($columnas, $archivos));
        } catch (Throwable $error) {
            $archivos->descartar();

            throw $error;
        }

        // Both run against the caller's transaction when there is one; afterCommit runs at once otherwise.
        DB::afterRollBack($archivos->descartar(...));
        DB::afterCommit(fn () => ImagenDePortada::borrar($sobrantes));

        return $textos;
    }

    /**
     * @param  array<string, mixed>  $columnas
     * @return array{TextosDePortada, list<string>} the saved row and the files it no longer uses
     */
    private function guardar(array $columnas, ArchivosDePortada $archivos): array
    {
        $textos = TextosDePortada::query()->whereKey(TextosDePortada::FILA)->lockForUpdate()->first() ?? new TextosDePortada;
        $anteriores = ArchivosDePortada::de($textos);
        $textos->forceFill(['id' => TextosDePortada::FILA, ...$columnas]);
        $usados = ArchivosDePortada::de($textos);
        $perdidos = array_filter($usados, fn (string $ruta): bool => ! $archivos->esNuevo($ruta) && ! ImagenDePortada::esIncluida($ruta) && ! in_array($ruta, $anteriores, true));
        throw_if($perdidos !== [], ReglaDeNegocioIncumplida::class, 'Otra persona cambió un archivo de la portada mientras editabas. Vuelve a abrir la página e inténtalo de nuevo.');
        $textos->save();

        return [$textos, array_values(array_diff($anteriores, $usados))];
    }
}
