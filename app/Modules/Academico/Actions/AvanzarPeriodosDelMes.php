<?php

declare(strict_types=1);

namespace App\Modules\Academico\Actions;

use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Models\Periodo;
use App\Shared\Support\Database\Transaccion;

// The monthly period and the Posgrado one that start together open their enrollment and start at once; each one closes on its own.
final readonly class AvanzarPeriodosDelMes
{
    public function __construct(private CambiarEstadoPeriodo $cambiarEstadoPeriodo) {}

    public function __invoke(int $periodoId, EstadoPeriodo $destino, bool $antesDelInicio = false): Periodo
    {
        return Transaccion::ejecutar(function () use ($periodoId, $destino, $antesDelInicio): Periodo {
            $periodo = Periodo::query()->whereKey($periodoId)->firstOrFail();

            // In id order, the one every change of several periods follows.
            collect([$periodo, $periodo->companero()])->filter()->sortBy('id')
                ->each(fn (Periodo $cada): Periodo => ($this->cambiarEstadoPeriodo)($cada->id, $destino, $antesDelInicio));

            return $periodo->refresh();
        });
    }
}
