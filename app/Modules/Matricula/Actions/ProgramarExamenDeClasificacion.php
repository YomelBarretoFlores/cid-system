<?php

declare(strict_types=1);

namespace App\Modules\Matricula\Actions;

use App\Modules\Docencia\Contracts\ProgramacionDeExamen;
use App\Modules\Matricula\Enums\EstadoSolicitudClasificacion;
use App\Modules\Matricula\Enums\PermisoClasificacion;
use App\Modules\Matricula\Models\SolicitudClasificacion;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;

final readonly class ProgramarExamenDeClasificacion
{
    public function __construct(private ProgramacionDeExamen $programacion) {}

    public function __invoke(int $solicitudId, User $usuario, CarbonImmutable $fecha, int $docenteId, ?string $registro = null): SolicitudClasificacion
    {
        throw_unless($usuario->can(PermisoClasificacion::Evaluar->value), ReglaDeNegocioIncumplida::class, 'No tienes permiso para programar exámenes de clasificación.');

        return Transaccion::ejecutar(function () use ($solicitudId, $fecha, $docenteId, $registro): SolicitudClasificacion {
            $solicitud = SolicitudClasificacion::query()->whereKey($solicitudId)->lockForUpdate()->firstOrFail();

            if ($solicitud->estado !== EstadoSolicitudClasificacion::PendienteEvaluacion) {
                throw new ReglaDeNegocioIncumplida("La solicitud ya está {$solicitud->estado->etiqueta()}.");
            }

            // The request expires that day, and an expired one takes no result.
            if ($fecha->setTimezone('America/Lima')->toDateString() > $solicitud->vence_en->toDateString()) {
                throw new ReglaDeNegocioIncumplida("La solicitud vence el {$solicitud->vence_en->format('d/m/Y')}: programa el examen hasta ese día.");
            }

            $solicitud->update(($this->programacion)($solicitud->idioma_id, null, $fecha, $docenteId, $registro)->columnas());

            return $solicitud;
        });
    }
}
