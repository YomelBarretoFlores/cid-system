<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Support;

use App\Modules\Docencia\Enums\EstadoAsistencia;
use App\Modules\Docencia\Models\Asistencia;

// What a student may do with a class: the delegate confirms when present at the closing call; the alternate only when the delegate was not.
final readonly class RolDeConfirmacion
{
    public function __construct(
        public int $matriculaId,
        public ?int $delegadoId,
        public ?int $alternoId,
    ) {}

    /**
     * @param  iterable<Asistencia>  $asistencias  of one class
     * @return list<int> enrollments whose final state is present
     */
    public static function presentes(iterable $asistencias): array
    {
        $presentes = [];

        foreach ($asistencias as $asistencia) {
            if (EstadoAsistencia::efectivo($asistencia->estado, $asistencia->estado_cierre) === EstadoAsistencia::Presente) {
                $presentes[] = $asistencia->matricula_id;
            }
        }

        return $presentes;
    }

    public function esAlterno(): bool
    {
        return $this->matriculaId === $this->alternoId;
    }

    /**
     * @param  list<int>  $presentes
     */
    public function delegadoPresente(array $presentes): bool
    {
        return $this->delegadoId !== null && in_array($this->delegadoId, $presentes, true);
    }

    /**
     * @param  list<int>  $presentes
     */
    public function puedeConfirmar(array $presentes): bool
    {
        return in_array($this->matriculaId, $presentes, true) && (! $this->esAlterno() || ! $this->delegadoPresente($presentes));
    }
}
