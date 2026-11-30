<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Support;

use App\Modules\Academico\Data\HorarioDeGrupo;
use App\Modules\Docencia\Data\ClaseProgramada;
use App\Modules\Docencia\Data\SesionDeAsistencia;
use App\Modules\Docencia\Enums\EstadoDeSesion;
use Carbon\CarbonImmutable;

// The SGA attendance sheet: every class of the period, held ones with the student's state, plus held classes outside the schedule.
final class SesionesDelEstudiante
{
    /**
     * @param  array<string, EstadoDeSesion>  $registradas  state of each held class by date|start time
     * @param  list<ClaseProgramada>  $noDictadas
     * @return list<SesionDeAsistencia>
     */
    public static function de(HorarioDeGrupo $horario, array $registradas, array $noDictadas, ?string $desde): array
    {
        $sinDictar = array_flip(array_map(fn (ClaseProgramada $clase): string => $clase->clave(), $noDictadas));
        $estados = [];

        foreach (ClasesDelHorario::delPeriodo($horario) as $clase) {
            if ($desde === null || $clase->fecha->toDateString() >= $desde) {
                $estados[$clase->clave()] = isset($sinDictar[$clase->clave()]) ? EstadoDeSesion::NoDictada : EstadoDeSesion::Pendiente;
            }
        }

        $estados = [...$estados, ...$registradas];
        ksort($estados);
        $primeraSemana = CarbonImmutable::parse($horario->periodoInicio->toDateString(), ClasesDelHorario::ZONA)->startOfWeek();

        return array_map(function (string $clave) use ($estados, $primeraSemana): SesionDeAsistencia {
            $fecha = CarbonImmutable::parse(substr($clave, 0, 10), ClasesDelHorario::ZONA);

            return new SesionDeAsistencia($fecha, intdiv((int) $primeraSemana->diffInDays($fecha->startOfWeek()), 7) + 1, $estados[$clave]);
        }, array_keys($estados));
    }
}
