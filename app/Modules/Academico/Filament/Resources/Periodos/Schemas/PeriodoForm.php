<?php

declare(strict_types=1);

namespace App\Modules\Academico\Filament\Resources\Periodos\Schemas;

use App\Modules\Academico\Enums\TipoDePeriodo;
use App\Modules\Academico\Models\Periodo;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

final class PeriodoForm
{
    public const string PERIODO_REPETIDO = 'Ya existe un periodo con ese número y tipo en el año.';

    public const string PREFIJO_DE_POSGRADO = 'posgrado_';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('anio')->label('Año')->required()->integer()->minValue(2000)->maxValue(2100),
                TextInput::make('numero')
                    ->label('Número de mes')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(12)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get, ?Periodo $record): Unique => $rule->where('anio', $get('anio'))->where('tipo', ($record->tipo ?? TipoDePeriodo::Mensual)->value))
                    ->validationMessages(['unique' => self::PERIODO_REPETIDO]),
                TextInput::make('nombre')->label('Nombre')->required()->maxLength(60)->columnSpanFull(),
                TextEntry::make('tipo')->label('Tipo')->formatStateUsing(fn (TipoDePeriodo $state): string => $state->etiqueta())->visibleOn('edit')->columnSpanFull(),
                DatePicker::make('fecha_inicio')->label('Inicio de clases')->required()
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set): mixed => $get('con_posgrado') === true ? self::proponerFin($get, $set) : null),
                DatePicker::make('fecha_fin')->label('Fin de clases')->required()->after('fecha_inicio'),
                DatePicker::make('matricula_inicio')->label('Matrícula desde')->required(),
                DatePicker::make('matricula_fin')
                    ->label('Matrícula hasta')
                    ->required()
                    ->afterOrEqual('matricula_inicio')
                    ->beforeOrEqual('fecha_fin')
                    ->helperText('Puede llegar hasta el fin de clases, si se recibe estudiantes con las clases en marcha.'),
                DatePicker::make('matricula_extemporanea_fin')
                    ->label('Matrícula extemporánea hasta')
                    ->columnSpanFull()
                    ->after('matricula_fin')
                    ->beforeOrEqual('fecha_fin')
                    ->helperText('Opcional. Después de la matrícula regular; el pago de matrícula lleva el recargo de la configuración de pagos.'),
                DatePicker::make('actas_inicio')
                    ->label('Actas finales desde')
                    ->requiredWith('actas_fin')
                    ->helperText('Días en que el docente puede validar y cerrar el acta final.'),
                DatePicker::make('actas_fin')
                    ->label('Actas finales hasta')
                    ->requiredWith('actas_inicio')
                    ->afterOrEqual('actas_inicio'),
                Toggle::make('con_posgrado')
                    ->label('Este mes también empiezan grupos de Posgrado')
                    ->default(false)
                    ->live()
                    ->afterStateUpdated(fn (bool $state, Get $get, Set $set): mixed => $state ? self::proponerFin($get, $set) : null)
                    ->visibleOn('create')
                    ->columnSpanFull()
                    ->helperText('Los grupos de Posgrado estudian un nivel completo en varios meses, con una sola acta. Si no lo marcas ahora, puedes agregarlo después al editar el periodo.'),
                Fieldset::make('Posgrado')
                    ->columns(2)
                    ->columnSpanFull()
                    ->visible(fn (string $operation, Get $get): bool => $operation === 'create' && $get('con_posgrado') === true)
                    ->schema(CamposDePosgrado::lista(self::PREFIJO_DE_POSGRADO)),
            ]);
    }

    private static function proponerFin(Get $get, Set $set): mixed
    {
        return $set(self::PREFIJO_DE_POSGRADO.'fecha_fin', CamposDePosgrado::finPropuesto($get('fecha_inicio')));
    }
}
