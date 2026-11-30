<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Support;

use App\Modules\Academico\Data\HorarioDeGrupo;
use App\Modules\Academico\Data\SesionDeClase;
use App\Modules\Docencia\Data\ClaseProgramada;
use App\Modules\Docencia\Enums\LlamadosTomados;
use App\Modules\Docencia\Models\ClaseDictada;

// The classes of a group the teacher can open, newest first, each with the state the teacher sees.
final class ListaDeClases
{
    /**
     * @return list<array{clave: string, fecha: string, horas: string, estado: string}>
     */
    public static function de(HorarioDeGrupo $grupo): array
    {
        $estados = self::estados($grupo);

        return array_map(fn (ClaseProgramada $clase): array => [
            'clave' => $clase->clave(),
            'fecha' => SesionDeClase::DIAS_CORTOS[$clase->sesion->diaSemana].' '.$clase->fecha->format('d/m'),
            'horas' => substr($clase->sesion->horaInicio, 0, 5).' a '.substr($clase->sesion->horaFin, 0, 5),
            'estado' => $estados[$clase->clave()] ?? '',
        ], ClasesDelHorario::hastaHoy($grupo));
    }

    /**
     * @return array<string, string> by class key
     */
    private static function estados(HorarioDeGrupo $grupo): array
    {
        $noDictadas = collect(ClasesNoDictadas::de([$grupo])[$grupo->grupoId] ?? [])
            ->mapWithKeys(fn (ClaseProgramada $clase): array => [$clase->clave() => 'No dictada']);

        $registradas = ClaseDictada::query()->where('grupo_id', $grupo->grupoId)->get()
            ->mapWithKeys(fn (ClaseDictada $clase): array => [$clase->fecha->toDateString().'|'.substr($clase->hora_inicio, 0, 5) => EstadoDeLaClase::de($clase)->etiqueta().(LlamadosTomados::de($clase) === LlamadosTomados::SoloCierre ? ' · sin llamado de inicio' : '')]);

        return $noDictadas->merge($registradas)->all();
    }
}
