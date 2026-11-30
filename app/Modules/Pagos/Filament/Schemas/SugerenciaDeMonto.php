<?php

declare(strict_types=1);

namespace App\Modules\Pagos\Filament\Schemas;

use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Pagos\Data\ReporteDeRecaudacion;
use App\Modules\Pagos\Models\Tarifa;
use App\Modules\Pagos\Support\MontoEsperado;
use App\Modules\Pagos\Support\TarifaAplicable;
use App\Modules\Personas\Contracts\ConsultaDeVinculo;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

// Fills the amount with the fee in force for the payer, as the student portal does; an amount the cashier typed is kept.
final class SugerenciaDeMonto
{
    private const array CAMPOS = ['persona_id', 'concepto_id', 'nivel', 'programa_id', 'fecha_pago'];

    public static function alCambiar(string $campo): Closure
    {
        return function (Get $get, Set $set, mixed $old) use ($campo): void {
            $estado = array_combine(self::CAMPOS, array_map(fn (string $nombre): mixed => $get($nombre), self::CAMPOS));
            $anterior = self::monto([...$estado, $campo => $old]);
            if (! self::sinCambiosDelCajero($get('monto'), $anterior)) {
                return;
            }

            $set('monto', self::monto($estado));
        };
    }

    // The amount field holds a number once typed or set (20.0), so it is compared in cents.
    private static function sinCambiosDelCajero(mixed $monto, ?string $anterior): bool
    {
        if ($monto === null || $monto === '') {
            return true;
        }

        return $anterior !== null && is_numeric($monto) && ReporteDeRecaudacion::centimosDe((string) $monto) === ReporteDeRecaudacion::centimosDe($anterior);
    }

    /**
     * @param  array<string, mixed>  $estado
     */
    private static function monto(array $estado): ?string
    {
        if (! is_numeric($estado['concepto_id']) || ! is_numeric($estado['persona_id'])) {
            return null;
        }

        $fecha = is_string($estado['fecha_pago']) && $estado['fecha_pago'] !== '' ? CarbonImmutable::parse($estado['fecha_pago'], 'America/Lima') : CarbonImmutable::today('America/Lima');
        $tarifa = TarifaAplicable::buscar(
            (int) $estado['concepto_id'],
            app(ConsultaDeVinculo::class)((int) $estado['persona_id']),
            $fecha,
            is_string($estado['nivel']) ? NivelCurricular::tryFrom($estado['nivel']) : null,
            is_numeric($estado['programa_id']) ? (int) $estado['programa_id'] : null,
        );

        return $tarifa instanceof Tarifa ? MontoEsperado::de((string) $tarifa->monto, $tarifa->concepto->tipo, $fecha)->monto : null;
    }
}
