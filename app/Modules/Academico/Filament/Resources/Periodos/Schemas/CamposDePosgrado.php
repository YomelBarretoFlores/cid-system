<?php

declare(strict_types=1);

namespace App\Modules\Academico\Filament\Resources\Periodos\Schemas;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Forms\Components\DatePicker;

// Only what differs from the monthly period: Posgrado groups share its start and its enrollment dates.
final class CamposDePosgrado
{
    /**
     * @return list<DatePicker>
     */
    public static function lista(string $prefijo = ''): array
    {
        return [
            DatePicker::make("{$prefijo}fecha_fin")->label('Fin de clases de Posgrado')->required()->columnSpanFull()
                ->helperText('Se proponen tres meses; cámbialo si el grupo termina otro día.'),
            DatePicker::make("{$prefijo}actas_inicio")->label('Actas de Posgrado desde')->requiredWith("{$prefijo}actas_fin")
                ->helperText('Días en que el docente puede validar y cerrar el acta final de Posgrado.'),
            DatePicker::make("{$prefijo}actas_fin")->label('Actas de Posgrado hasta')->requiredWith("{$prefijo}actas_inicio")->afterOrEqual("{$prefijo}actas_inicio"),
        ];
    }

    /**
     * @param  array<string, mixed>  $formulario
     * @return array{fecha_fin: string, actas_inicio: ?string, actas_fin: ?string}
     */
    public static function datos(array $formulario, string $prefijo = ''): array
    {
        $fecha = fn (string $campo): ?string => is_string($formulario[$prefijo.$campo] ?? null) && $formulario[$prefijo.$campo] !== '' ? $formulario[$prefijo.$campo] : null;

        return ['fecha_fin' => (string) $fecha('fecha_fin'), 'actas_inicio' => $fecha('actas_inicio'), 'actas_fin' => $fecha('actas_fin')];
    }

    public static function finPropuesto(mixed $inicio): ?string
    {
        $fecha = match (true) {
            $inicio instanceof CarbonInterface => CarbonImmutable::instance($inicio),
            is_string($inicio) && $inicio !== '' => CarbonImmutable::parse($inicio),
            default => null,
        };

        return $fecha?->addMonthsNoOverflow(3)->subDay()->toDateString();
    }
}
