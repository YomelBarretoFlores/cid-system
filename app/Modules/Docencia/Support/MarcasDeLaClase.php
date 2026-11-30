<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Support;

use App\Modules\Docencia\Enums\Llamado;
use App\Modules\Docencia\Models\Asistencia;
use App\Modules\Docencia\Models\ClaseDictada;

// What a class has saved per call, and which call column the teacher can edit on screen.
final class MarcasDeLaClase
{
    // Mirrors where RegistrarAsistencia and RegistrarLlamadoDeCierre write: a single call after the first one lands in the closing column.
    public static function columnaEditable(Llamado $llamado, bool $conInicio): ?string
    {
        return match ($llamado) {
            Llamado::Inicio, Llamado::Anterior => 'inicio',
            Llamado::Cierre => 'cierre',
            Llamado::Posterior => $conInicio ? 'cierre' : 'inicio',
            Llamado::Cerrado => null,
        };
    }

    /**
     * Titles of the call columns by storage key; a registro posterior is one call, not a start and a closing.
     *
     * @return array<string, string>
     */
    public static function columnas(Llamado $llamado, bool $conInicio, bool $registroPosterior): array
    {
        if (! $registroPosterior && $llamado !== Llamado::Posterior) {
            return ['inicio' => 'Inicio', 'cierre' => 'Cierre'];
        }

        return $conInicio ? ['inicio' => 'Inicio', 'cierre' => 'Registro posterior'] : ['inicio' => 'Registro posterior'];
    }

    /**
     * @return array<int, array{inicio: ?string, cierre: ?string}> by enrollment id
     */
    public static function guardadas(?ClaseDictada $clase): array
    {
        if (! $clase instanceof ClaseDictada) {
            return [];
        }

        return Asistencia::query()->where('clase_id', $clase->id)->get()
            ->mapWithKeys(fn (Asistencia $asistencia): array => [$asistencia->matricula_id => ['inicio' => $asistencia->estado?->value, 'cierre' => $asistencia->estado_cierre?->value]])
            ->all();
    }
}
