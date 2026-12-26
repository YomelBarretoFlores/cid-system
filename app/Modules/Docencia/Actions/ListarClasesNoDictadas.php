<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Actions;

use App\Modules\Academico\Contracts\GruposDelPeriodo;
use App\Modules\Academico\Contracts\HorariosDeGrupos;
use App\Modules\Academico\Data\HorarioDeGrupo;
use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Docencia\Contracts\DocentesDeGrupos;
use App\Modules\Docencia\Data\ClaseNoDictada;
use App\Modules\Docencia\Data\ClaseProgramada;
use App\Modules\Docencia\Models\CargaAcademica;
use App\Modules\Docencia\Support\ClasesNoDictadas;

// The classes not given of the groups with an assigned teacher, newest first, for the coordination's class control.
final readonly class ListarClasesNoDictadas
{
    public function __construct(
        private HorariosDeGrupos $horariosDeGrupos,
        private GruposDelPeriodo $gruposDelPeriodo,
        private DocentesDeGrupos $docentesDeGrupos,
    ) {}

    /**
     * @return list<ClaseNoDictada>
     */
    public function __invoke(?int $periodoId = null, ?int $docenteId = null, ?int $grupoId = null): array
    {
        $ids = CargaAcademica::query()
            ->when($docenteId !== null, fn ($consulta) => $consulta->where('docente_id', $docenteId))
            ->when($grupoId !== null, fn ($consulta) => $consulta->where('grupo_id', $grupoId))
            ->when($periodoId !== null, fn ($consulta) => $consulta->whereIntegerInRaw('grupo_id', ($this->gruposDelPeriodo)((int) $periodoId)))
            ->pluck('grupo_id')
            ->map(intval(...))
            ->all();
        $ids = array_values($ids);

        if ($ids === []) {
            return [];
        }

        $grupos = array_values(array_filter(
            ($this->horariosDeGrupos)($ids),
            fn (HorarioDeGrupo $grupo): bool => $grupo->estado !== EstadoGrupo::Cancelado,
        ));
        $docentes = ($this->docentesDeGrupos)(array_map(fn (HorarioDeGrupo $grupo): int => $grupo->grupoId, $grupos));
        $noDictadas = ClasesNoDictadas::de($grupos);
        $filas = [];

        foreach ($grupos as $grupo) {
            foreach ($noDictadas[$grupo->grupoId] ?? [] as $clase) {
                $filas[] = $this->fila($clase, $grupo, $docentes[$grupo->grupoId] ?? '—');
            }
        }

        usort($filas, fn (ClaseNoDictada $a, ClaseNoDictada $b): int => [$b->fecha->toDateString(), $b->horario, $a->grupo] <=> [$a->fecha->toDateString(), $a->horario, $b->grupo]);

        return $filas;
    }

    private function fila(ClaseProgramada $clase, HorarioDeGrupo $grupo, string $docente): ClaseNoDictada
    {
        return new ClaseNoDictada($clase->fecha, substr($clase->sesion->horaInicio, 0, 5).' – '.substr($clase->sesion->horaFin, 0, 5), $grupo->codigo, $docente);
    }
}
