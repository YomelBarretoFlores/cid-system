<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Actions;

use App\Modules\Academico\Contracts\CursosDeGrupos;
use App\Modules\Academico\Contracts\EsquemasDeGrupos;
use App\Modules\Academico\Data\HorarioDeGrupo;
use App\Modules\Certificacion\Contracts\EstadosDeActas;
use App\Modules\Docencia\Data\ClaseProgramada;
use App\Modules\Docencia\Data\ResumenDeMiGrupo;
use App\Modules\Docencia\Models\ClaseDictada;
use App\Modules\Docencia\Models\NotaParcial;
use App\Modules\Docencia\Support\ClasesDelHorario;
use App\Modules\Docencia\Support\ClasesNoDictadas;
use App\Modules\Matricula\Contracts\EstudiantesDeGrupos;
use App\Modules\Matricula\Data\EstudianteDelGrupo;

// The cards of "Mis grupos": per group, the classes held over the programmed ones, the grades recorded and the acta.
final readonly class ResumirMisGrupos
{
    public function __construct(
        private ListarGruposDelDocente $listarGrupos,
        private EstadosDeActas $estadosDeActas,
        private EstudiantesDeGrupos $estudiantesDeGrupos,
        private EsquemasDeGrupos $esquemasDeGrupos,
        private CursosDeGrupos $cursosDeGrupos,
    ) {}

    /**
     * @return list<ResumenDeMiGrupo>
     */
    public function __invoke(int $docenteId): array
    {
        $grupos = ($this->listarGrupos)($docenteId);
        $ids = array_map(fn (HorarioDeGrupo $grupo): int => $grupo->grupoId, $grupos);
        $actas = ($this->estadosDeActas)($ids);
        $noDictadas = ClasesNoDictadas::de($grupos);
        $dictadas = ClaseDictada::query()->whereIn('grupo_id', $ids)->groupBy('grupo_id')->selectRaw('grupo_id, count(*) as total')->pluck('total', 'grupo_id');

        $notas = $this->notas($ids);
        $cursos = ($this->cursosDeGrupos)($ids);

        return array_map(function (HorarioDeGrupo $grupo) use ($actas, $dictadas, $noDictadas, $notas, $cursos): ResumenDeMiGrupo {
            $programadas = ClasesDelHorario::delPeriodo($grupo);
            $hoy = ClasesDelHorario::hoy();
            $proxima = collect($programadas)->first(fn (ClaseProgramada $clase): bool => $clase->fecha->gte($hoy));
            [$registradas, $esperadas] = $notas[$grupo->grupoId];
            $curso = $cursos[$grupo->grupoId] ?? null;

            return new ResumenDeMiGrupo(
                grupo: $grupo,
                dictadas: (int) ($dictadas[$grupo->grupoId] ?? 0),
                programadas: count($programadas),
                noDictadas: count($noDictadas[$grupo->grupoId] ?? []),
                proxima: $proxima,
                esHoy: $proxima instanceof ClaseProgramada && $proxima->fecha->isSameDay($hoy),
                notasRegistradas: $registradas,
                notasEsperadas: $esperadas,
                acta: $actas[$grupo->grupoId] ?? null,
                actasInicio: $curso?->actasInicio,
                actasFin: $curso?->actasFin,
            );
        }, $grupos);
    }

    /**
     * @param  list<int>  $grupoIds
     * @return array<int, array{int, int}> group id => grades recorded for the active students and grades the scheme expects from them
     */
    private function notas(array $grupoIds): array
    {
        $estudiantes = ($this->estudiantesDeGrupos)($grupoIds);
        $esquemas = ($this->esquemasDeGrupos)($grupoIds);
        $porMatricula = NotaParcial::query()->whereIntegerInRaw('grupo_id', $grupoIds)->whereNotNull('nota')
            ->groupBy('grupo_id', 'matricula_id')->selectRaw('grupo_id, matricula_id, count(*) as total')
            ->toBase()->get()->groupBy('grupo_id')->map->pluck('total', 'matricula_id');
        $resumen = [];

        foreach ($grupoIds as $grupoId) {
            $delGrupo = $estudiantes[$grupoId] ?? [];
            $registradas = array_sum(array_map(fn (EstudianteDelGrupo $estudiante): int => (int) ($porMatricula[$grupoId][$estudiante->matriculaId] ?? 0), $delGrupo));
            $resumen[$grupoId] = [$registradas, count($delGrupo) * count(($esquemas[$grupoId] ?? null)?->ingresadas() ?? [])];
        }

        return $resumen;
    }
}
