<?php

declare(strict_types=1);

namespace App\Modules\Academico\Actions;

use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Academico\Support\CierreDeGruposCompletos;
use App\Shared\Support\Database\Transaccion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

// Classes may start while enrollment goes on, so the daily task closes the complete groups once the window of their period is over.
final readonly class CerrarMatriculasTerminadas
{
    public function __construct(private CierreDeGruposCompletos $cierreDeGruposCompletos) {}

    /**
     * @return list<string> the names of the periods whose groups were closed
     */
    public function __invoke(): array
    {
        $terminados = $this->terminados()->orderBy('id')->pluck('id');

        return array_values($terminados->map(fn (int $periodoId): ?string => Transaccion::ejecutar(function () use ($periodoId): ?string {
            $periodo = $this->terminados()->whereKey($periodoId)->lockForUpdate()->first();

            if (! $periodo instanceof Periodo) {
                return null;
            }

            ($this->cierreDeGruposCompletos)($periodo);

            return $periodo->nombre;
        }))->filter()->all());
    }

    /**
     * @return Builder<Periodo>
     */
    private function terminados(): Builder
    {
        return Periodo::query()
            ->where('estado', EstadoPeriodo::EnCurso)
            ->whereRaw('coalesce(matricula_extemporanea_fin, matricula_fin) < ?', [CarbonImmutable::today('America/Lima')->toDateString()])
            ->whereHas('grupos', fn (Builder $grupos): Builder => $grupos->where('estado', EstadoGrupo::Abierto)->whereColumn('matriculados', '>=', 'cupo_minimo'));
    }
}
