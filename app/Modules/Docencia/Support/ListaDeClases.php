<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Support;

use App\Modules\Academico\Data\HorarioDeGrupo;
use App\Modules\Academico\Data\SesionDeClase;
use App\Modules\Docencia\Data\ClaseProgramada;
use App\Modules\Docencia\Enums\LlamadosTomados;
use App\Modules\Docencia\Models\ClaseDictada;

// Every programmed class of the period, oldest first, each with the state the teacher sees; the ones that did not start yet cannot be opened.
final class ListaDeClases
{
    /**
     * @return list<array{clave: string, fecha: string, horas: string, estado: string, futura: bool}>
     */
    public static function de(HorarioDeGrupo $grupo): array
    {
        $estados = self::estados($grupo);
        $ahora = ClasesDelHorario::ahora();

        return array_map(function (ClaseProgramada $clase) use ($estados, $ahora): array {
            $futura = ! VentanasDeLlamado::de($clase->fecha, $clase->sesion)->yaAbrio($ahora);

            return [
                'clave' => $clase->clave(),
                'fecha' => SesionDeClase::DIAS_CORTOS[$clase->sesion->diaSemana].' '.$clase->fecha->format('d/m'),
                'horas' => substr($clase->sesion->horaInicio, 0, 5).' a '.substr($clase->sesion->horaFin, 0, 5),
                'estado' => $futura ? 'Aún no empieza' : ($estados[$clase->clave()] ?? ''),
                'futura' => $futura,
            ];
        }, ClasesDelHorario::delPeriodo($grupo));
    }

    // The class whose calls are open now, else the latest one whose first call already opened; '' when none opened yet.
    public static function activa(HorarioDeGrupo $grupo): string
    {
        $ahora = ClasesDelHorario::ahora();
        $abiertas = ClasesDelHorario::hastaHoy($grupo);
        $enCurso = collect($abiertas)->first(function (ClaseProgramada $clase) use ($ahora): bool {
            $ventanas = VentanasDeLlamado::de($clase->fecha, $clase->sesion);

            return $ventanas->inicioAbierto($ahora) || $ventanas->cierreAbierto($ahora);
        });

        return ($enCurso ?? $abiertas[0] ?? null)?->clave() ?? '';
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
