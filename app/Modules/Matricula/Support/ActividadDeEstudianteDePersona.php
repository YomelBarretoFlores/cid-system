<?php

declare(strict_types=1);

namespace App\Modules\Matricula\Support;

use App\Modules\Matricula\Contracts\ActividadDeEstudiante;
use App\Modules\Matricula\Models\Matricula;
use App\Modules\Matricula\Models\SolicitudClasificacion;
use App\Modules\Pagos\Contracts\ResumenDePagosDePersona;

final readonly class ActividadDeEstudianteDePersona implements ActividadDeEstudiante
{
    public function __construct(private ResumenDePagosDePersona $pagos) {}

    public function __invoke(int $personaId): bool
    {
        if (Matricula::query()->where('persona_id', $personaId)->exists() || SolicitudClasificacion::query()->where('persona_id', $personaId)->exists()) {
            return true;
        }

        $pagos = ($this->pagos)($personaId);

        return $pagos->porValidar + $pagos->validados > 0 || $pagos->ultimoRechazo instanceof \App\Modules\Pagos\Data\PagoRechazado;
    }
}
