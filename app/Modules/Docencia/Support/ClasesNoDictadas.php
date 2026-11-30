<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Support;

use App\Modules\Academico\Data\HorarioDeGrupo;
use App\Modules\Docencia\Data\ClaseProgramada;
use App\Modules\Docencia\Models\ClaseDictada;

// A programmed class of the period is not given when its late-registration deadline has passed and nobody recorded it.
final class ClasesNoDictadas
{
    /**
     * @param  list<HorarioDeGrupo>  $grupos
     * @return array<int, list<ClaseProgramada>> by group id, oldest first; groups without classes not given are left out
     */
    public static function de(array $grupos): array
    {
        if ($grupos === []) {
            return [];
        }

        $ahora = ClasesDelHorario::ahora();
        $registradas = ClaseDictada::query()
            ->whereIntegerInRaw('grupo_id', array_map(fn (HorarioDeGrupo $grupo): int => $grupo->grupoId, $grupos))
            ->toBase()
            ->get(['grupo_id', 'fecha', 'hora_inicio'])
            ->mapWithKeys(fn (object $clase): array => ["{$clase->grupo_id}|".substr((string) $clase->fecha, 0, 10).'|'.substr((string) $clase->hora_inicio, 0, 5) => true]);
        $resultado = [];

        foreach ($grupos as $grupo) {
            $clases = array_values(array_filter(
                ClasesDelHorario::delPeriodo($grupo),
                fn (ClaseProgramada $clase): bool => ! $registradas->has("{$grupo->grupoId}|{$clase->clave()}") && VentanasDeLlamado::de($clase->fecha, $clase->sesion)->posteriorVencido($ahora),
            ));

            if ($clases !== []) {
                $resultado[$grupo->grupoId] = $clases;
            }
        }

        return $resultado;
    }
}
