<?php

declare(strict_types=1);

namespace App\Modules\Matricula\Filament\Resources\SolicitudesClasificacion\Actions;

use App\Modules\Academico\Contracts\CatalogoDeIdiomas;
use App\Modules\Academico\Data\IdiomaDelCatalogo;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Docencia\Contracts\DocentesHabilitados;
use App\Modules\Matricula\Actions\CorregirResultadoDeClasificacion;
use App\Modules\Matricula\Actions\ProgramarExamenDeClasificacion;
use App\Modules\Matricula\Actions\RegistrarResultadoDeClasificacion;
use App\Modules\Matricula\Data\ResultadoDeClasificacion;
use App\Modules\Matricula\Enums\EstadoSolicitudClasificacion;
use App\Modules\Matricula\Models\SolicitudClasificacion;
use App\Shared\Auth\Models\User;
use App\Shared\Parametros\Contracts\ParametrosDelSistema;
use App\Shared\Support\Filament\AccionDeNegocio;
use App\Shared\Support\Filament\ProgramarExamen;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

final class AccionesDeSolicitudClasificacion
{
    public static function programarExamen(): Action
    {
        return ProgramarExamen::accion()
            ->schema(fn (SolicitudClasificacion $record): array => ProgramarExamen::campos(app(DocentesHabilitados::class)($record->idioma_id, NivelCurricular::Basico)))
            ->action(fn (Action $action, SolicitudClasificacion $record, array $data) => AccionDeNegocio::ejecutar(
                $action,
                fn (User $usuario): SolicitudClasificacion => app(ProgramarExamenDeClasificacion::class)($record->id, $usuario, ...ProgramarExamen::datos($data)),
                'Examen programado',
            ))
            ->authorize('evaluar')
            ->visible(fn (SolicitudClasificacion $record): bool => $record->estado === EstadoSolicitudClasificacion::PendienteEvaluacion);
    }

    public static function registrarResultado(): Action
    {
        return Action::make('registrarResultado')
            ->label('Registrar resultado')
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->color('success')
            ->authorize('evaluar')
            ->visible(fn (SolicitudClasificacion $record): bool => $record->estado === EstadoSolicitudClasificacion::PendienteEvaluacion)
            ->modalDescription('El ciclo asignado queda habilitado para la matrícula del estudiante en este idioma.')
            ->schema(self::camposDelResultado())
            ->action(fn (Action $action, SolicitudClasificacion $record, array $data) => AccionDeNegocio::ejecutar(
                $action,
                fn (User $usuario): SolicitudClasificacion => app(RegistrarResultadoDeClasificacion::class)($record->id, self::resultado($data), $usuario),
                'Resultado registrado',
            ))
            ->after(fn (SolicitudClasificacion $record): SolicitudClasificacion => $record->refresh());
    }

    public static function corregirResultado(): Action
    {
        return Action::make('corregirResultado')
            ->label('Corregir resultado')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('warning')
            ->authorize('evaluar')
            ->visible(fn (SolicitudClasificacion $record): bool => $record->estado === EstadoSolicitudClasificacion::Evaluado)
            ->modalDescription('El ciclo habilitado cambia con el resultado solo si aún proviene de esta clasificación y el estudiante no se matriculó en él; si no, use «Ajustar ciclo habilitado» en Ciclos habilitados.')
            ->fillForm(fn (SolicitudClasificacion $record): array => [
                'fecha_examen' => $record->fecha_examen?->toDateString(),
                'puntaje' => $record->puntaje,
                'ciclo_id' => $record->ciclo_asignado_id,
                'observaciones' => $record->observaciones,
            ])
            ->schema([
                ...self::camposDelResultado(),
                Textarea::make('motivo')->label('Motivo de la corrección')->required()->minLength(5)->maxLength(500)->rows(2),
            ])
            ->action(fn (Action $action, SolicitudClasificacion $record, array $data) => AccionDeNegocio::ejecutar(
                $action,
                fn (User $usuario): SolicitudClasificacion => app(CorregirResultadoDeClasificacion::class)($record->id, self::resultado($data), (string) $data['motivo'], $usuario),
                'Resultado corregido',
            ))
            ->after(fn (SolicitudClasificacion $record): SolicitudClasificacion => $record->refresh());
    }

    /**
     * @return list<Field>
     */
    private static function camposDelResultado(): array
    {
        return [
            DatePicker::make('fecha_examen')
                ->label('Fecha del examen')
                ->default(fn (SolicitudClasificacion $record): string => min($record->examen_en?->setTimezone('America/Lima')->toDateString() ?? self::hoy(), self::hoy()))
                ->maxDate(fn (): string => self::hoy())
                ->required(),
            TextInput::make('puntaje')->label('Puntaje')->numeric()->minValue(0)->maxValue(fn (): int => app(ParametrosDelSistema::class)()->puntajeMaximoClasificacion)->step(0.01)->required(),
            Select::make('ciclo_id')
                ->label('Ciclo asignado')
                ->options(fn (SolicitudClasificacion $record): array => self::ciclosDelIdioma($record->idioma_id))
                ->required(),
            Textarea::make('observaciones')->label('Observaciones')->maxLength(1000)->rows(3),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function ciclosDelIdioma(int $idiomaId): array
    {
        $idioma = collect(app(CatalogoDeIdiomas::class)())->first(fn (IdiomaDelCatalogo $idioma): bool => $idioma->id === $idiomaId);

        return $idioma->ciclos ?? [];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function resultado(array $data): ResultadoDeClasificacion
    {
        return new ResultadoDeClasificacion(
            CarbonImmutable::parse((string) $data['fecha_examen']),
            (string) $data['puntaje'],
            (int) $data['ciclo_id'],
            isset($data['observaciones']) ? (string) $data['observaciones'] : null,
        );
    }

    private static function hoy(): string
    {
        return CarbonImmutable::today('America/Lima')->toDateString();
    }
}
