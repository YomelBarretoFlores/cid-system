<?php

declare(strict_types=1);

namespace App\Modules\Academico\Actions;

use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Models\Periodo;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

// The daily task starts the classes of the periods that begin today while nobody pressed "Iniciar periodo"; only today, so a period sent back to enrollment is not started again. One that cannot start is logged and the others go on.
final readonly class IniciarClasesPendientes
{
    public function __construct(private CambiarEstadoPeriodo $cambiarEstadoPeriodo) {}

    /**
     * @return list<string> the names of the periods started
     */
    public function __invoke(): array
    {
        $pendientes = Periodo::query()
            ->where('estado', EstadoPeriodo::MatriculaAbierta)
            ->whereDate('fecha_inicio', CarbonImmutable::today('America/Lima')->toDateString())
            ->orderBy('fecha_inicio')
            ->orderBy('id')
            ->get(['id', 'nombre']);

        $iniciados = [];

        foreach ($pendientes as $periodo) {
            try {
                ($this->cambiarEstadoPeriodo)($periodo->id, EstadoPeriodo::EnCurso);
                $iniciados[] = $periodo->nombre;
            } catch (ReglaDeNegocioIncumplida $error) {
                Log::warning('No se pudieron iniciar las clases del periodo.', ['periodo_id' => $periodo->id, 'motivo' => $error->getMessage()]);
            }
        }

        return $iniciados;
    }
}
