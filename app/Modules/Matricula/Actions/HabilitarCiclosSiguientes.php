<?php

declare(strict_types=1);

namespace App\Modules\Matricula\Actions;

use App\Modules\Academico\Contracts\CatalogoDeIdiomas;
use App\Modules\Academico\Contracts\CiclosDeGrupos;
use App\Modules\Academico\Data\GrupoData;
use App\Modules\Academico\Data\IdiomaDelCatalogo;
use App\Modules\Matricula\Enums\OrigenHabilitacion;
use App\Modules\Matricula\Models\Habilitacion;
use App\Modules\Matricula\Models\Matricula;
use App\Modules\Matricula\Support\MovimientoDeMatricula;
use App\Shared\Support\Database\Transaccion;

// Passing a cycle enables the next one, and never lowers a cycle the student already reached by another way.
final readonly class HabilitarCiclosSiguientes
{
    public function __construct(
        private CiclosDeGrupos $ciclosDeGrupos,
        private CatalogoDeIdiomas $catalogoDeIdiomas,
    ) {}

    /**
     * @param  list<int>  $matriculasAprobadas  passed every cycle of their group
     * @param  list<int>  $conSoloElPrimerCiclo  passed only the first cycle of an accelerated group, so they go on to its second
     * @return int habilitations moved forward
     */
    public function __invoke(array $matriculasAprobadas, array $conSoloElPrimerCiclo = []): int
    {
        $matriculas = Matricula::query()->whereKey([...$matriculasAprobadas, ...$conSoloElPrimerCiclo])->get(['id', 'persona_id', 'grupo_id']);
        $grupos = ($this->ciclosDeGrupos)(array_values(array_map(intval(...), $matriculas->pluck('grupo_id')->unique()->all())));
        $idiomas = collect(($this->catalogoDeIdiomas)())->keyBy(fn (IdiomaDelCatalogo $idioma): int => $idioma->id);

        return $matriculas->sum(function (Matricula $matricula) use ($grupos, $idiomas, $conSoloElPrimerCiclo): int {
            $grupo = $grupos[$matricula->grupo_id];
            $ultimoAprobado = in_array($matricula->id, $conSoloElPrimerCiclo, true) ? $grupo->cicloId : ($grupo->cicloHastaId ?? $grupo->cicloId);

            $idioma = $idiomas->get($grupo->idiomaId);
            $siguiente = $idioma?->siguienteActivo($ultimoAprobado);

            return $idioma === null || $siguiente === null ? 0 : (int) $this->habilitar($matricula->persona_id, $grupo, $siguiente, array_keys($idioma->ciclos));
        });
    }

    /**
     * @param  list<int>  $orden  cycle ids of the language in study order
     */
    private function habilitar(int $personaId, GrupoData $grupo, int $cicloId, array $orden): bool
    {
        return Transaccion::ejecutar(function () use ($personaId, $grupo, $cicloId, $orden): bool {
            MovimientoDeMatricula::bloquearPersona($personaId);
            $actual = Habilitacion::query()->where(['persona_id' => $personaId, 'idioma_id' => $grupo->idiomaId])->lockForUpdate()->first();

            // No row means the first cycle, the lowest position.
            if ($actual !== null && (int) array_search($actual->ciclo_id, $orden, true) >= (int) array_search($cicloId, $orden, true)) {
                return false;
            }

            Habilitacion::query()->updateOrCreate(
                ['persona_id' => $personaId, 'idioma_id' => $grupo->idiomaId],
                ['ciclo_id' => $cicloId, 'origen' => OrigenHabilitacion::Aprobacion, 'motivo' => null, 'actualizado_por' => null],
            );

            return true;
        });
    }
}
