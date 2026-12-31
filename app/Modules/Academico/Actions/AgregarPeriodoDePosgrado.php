<?php

declare(strict_types=1);

namespace App\Modules\Academico\Actions;

use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Enums\TipoDePeriodo;
use App\Modules\Academico\Models\Periodo;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use App\Shared\Ui\Formato;
use Carbon\CarbonImmutable;

// Posgrado groups that start in a month share its start and enrollment dates and only end later, with an acta of their own.
final readonly class AgregarPeriodoDePosgrado
{
    /**
     * @param  array{fecha_fin: string, actas_inicio?: ?string, actas_fin?: ?string}  $datos
     */
    public function __invoke(int $periodoId, array $datos): Periodo
    {
        return Transaccion::ejecutar(function () use ($periodoId, $datos): Periodo {
            $mensual = Periodo::query()->whereKey($periodoId)->lockForUpdate()->firstOrFail();
            $this->asegurarDisponible($mensual);
            $fin = CarbonImmutable::parse($datos['fecha_fin']);

            if ($fin->toDateString() <= $mensual->fecha_inicio->toDateString() || $fin->toDateString() < $mensual->finDeMatricula()->toDateString()) {
                throw new ReglaDeNegocioIncumplida('Las clases de Posgrado deben terminar después de su inicio y no antes que la matrícula.');
            }

            return Periodo::query()->create([
                ...$mensual->only(['anio', 'numero', 'fecha_inicio', 'matricula_inicio', 'matricula_fin', 'matricula_extemporanea_fin']),
                'tipo' => TipoDePeriodo::Nivel,
                'nombre' => $this->nombre($mensual->fecha_inicio, $fin),
                'fecha_fin' => $fin->toDateString(),
                'actas_inicio' => $datos['actas_inicio'] ?? null,
                'actas_fin' => $datos['actas_fin'] ?? null,
            ]);
        });
    }

    private function asegurarDisponible(Periodo $mensual): void
    {
        if ($mensual->tipo !== TipoDePeriodo::Mensual || $mensual->estado === EstadoPeriodo::Cerrado) {
            throw new ReglaDeNegocioIncumplida("No se puede agregar Posgrado al periodo {$mensual->nombre}.");
        }

        if ($mensual->delMismoMes() instanceof Periodo) {
            throw new ReglaDeNegocioIncumplida("El periodo {$mensual->nombre} ya tiene su periodo de Posgrado.");
        }
    }

    private function nombre(CarbonImmutable $inicio, CarbonImmutable $fin): string
    {
        return 'Posgrado: '.Formato::mes($inicio->month)." {$inicio->year} a ".Formato::mes($fin->month)." {$fin->year}";
    }
}
