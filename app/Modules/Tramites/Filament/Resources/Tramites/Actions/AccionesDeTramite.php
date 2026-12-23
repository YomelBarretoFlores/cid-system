<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Filament\Resources\Tramites\Actions;

use App\Modules\Academico\Contracts\CatalogoDeIdiomas;
use App\Modules\Academico\Contracts\GruposParaTraslado;
use App\Modules\Academico\Data\IdiomaDelCatalogo;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Docencia\Contracts\DocentesHabilitados;
use App\Modules\Matricula\Contracts\DocumentoDeMatriculaPorId;
use App\Modules\Tramites\Actions\AvanzarTramite;
use App\Modules\Tramites\Actions\CerrarTramiteSinAtender;
use App\Modules\Tramites\Actions\FinalizarTramite;
use App\Modules\Tramites\Actions\ObservarTramite;
use App\Modules\Tramites\Actions\ProgramarExamenDelTramite;
use App\Modules\Tramites\Actions\ReanudarTramite;
use App\Modules\Tramites\Data\DatosDeResolucion;
use App\Modules\Tramites\Enums\AccionFinal;
use App\Modules\Tramites\Enums\CondicionDeEtapa;
use App\Modules\Tramites\Enums\EstadoTramite;
use App\Modules\Tramites\Models\Tramite;
use App\Modules\Tramites\Support\ReclasificacionDelTramite;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Filament\AccionDeNegocio;
use App\Shared\Support\Filament\ProgramarExamen;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

final class AccionesDeTramite
{
    public static function avanzar(): Action
    {
        return Action::make('avanzar')
            ->label(fn (Tramite $record): string => 'Avanzar a «'.($record->etapas[$record->etapa_actual + 1]['nombre'] ?? '').'»')
            ->icon(Heroicon::OutlinedArrowRight)
            ->authorize('gestionar')
            ->visible(fn (Tramite $record): bool => self::puedeAvanzar($record) && ! self::siguienteEsLaUltima($record))
            ->requiresConfirmation()
            ->modalDescription('El estudiante recibirá un correo con el cambio.')
            ->action(fn (Action $action, Tramite $record) => AccionDeNegocio::ejecutar(
                $action,
                fn (User $usuario) => app(AvanzarTramite::class)($record->id, $usuario),
                'Trámite avanzado',
            ))
            ->after(fn (Tramite $record): Tramite => $record->refresh());
    }

    public static function programarExamen(): Action
    {
        return ProgramarExamen::accion()
            ->schema(fn (Tramite $record): array => ProgramarExamen::campos(self::docentes($record)))
            ->action(fn (Action $action, Tramite $record, array $data) => AccionDeNegocio::ejecutar(
                $action,
                fn (User $usuario): Tramite => app(ProgramarExamenDelTramite::class)($record->id, $usuario, ...ProgramarExamen::datos($data)),
                'Examen programado',
            ))
            ->authorize('gestionar')
            ->visible(fn (Tramite $record): bool => $record->estado === EstadoTramite::EnProceso && $record->accion_final->rindeExamen());
    }

    public static function finalizar(): Action
    {
        return Action::make('finalizar')
            ->label(fn (Tramite $record): string => 'Finalizar: «'.($record->etapas[count($record->etapas) - 1]['nombre'] ?? '').'»')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->authorize('gestionar')
            ->visible(fn (Tramite $record): bool => self::puedeAvanzar($record) && self::siguienteEsLaUltima($record))
            ->modalDescription(fn (Tramite $record): string => "Al finalizar se ejecuta: {$record->accion_final->etiqueta()}. El trámite queda cerrado y el estudiante recibe un correo.")
            ->schema(fn (Tramite $record): array => self::datosAlFinalizar($record))
            ->action(fn (Action $action, Tramite $record, array $data) => AccionDeNegocio::ejecutar(
                $action,
                fn (User $usuario) => app(FinalizarTramite::class)($record->id, $usuario, isset($data['grupo_destino']) ? (int) $data['grupo_destino'] : null, self::resolucion($data)),
                'Trámite finalizado',
            ))
            ->after(fn (Tramite $record): Tramite => $record->refresh());
    }

    public static function observar(): Action
    {
        return Action::make('observar')
            ->label('Observar')
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->color('warning')
            ->authorize('gestionar')
            ->visible(fn (Tramite $record): bool => in_array($record->estado, [EstadoTramite::EnProceso, EstadoTramite::PendientePago], true))
            ->modalDescription('El estudiante verá la observación en su portal y la recibirá por correo.')
            ->schema([self::motivo('Observación')])
            ->action(fn (Action $action, Tramite $record, array $data) => AccionDeNegocio::ejecutar(
                $action,
                fn (User $usuario) => app(ObservarTramite::class)($record->id, $usuario, (string) $data['motivo']),
                'Trámite observado',
            ))
            ->after(fn (Tramite $record): Tramite => $record->refresh());
    }

    public static function reanudar(): Action
    {
        return Action::make('reanudar')
            ->label('Levantar la observación')
            ->icon(Heroicon::OutlinedArrowPath)
            ->authorize('gestionar')
            ->visible(fn (Tramite $record): bool => $record->estado === EstadoTramite::Observado)
            ->requiresConfirmation()
            ->modalDescription('El trámite continúa desde su etapa actual; si la tasa sigue sin pagar, vuelve a esperar el pago.')
            ->action(fn (Action $action, Tramite $record) => AccionDeNegocio::ejecutar(
                $action,
                fn (User $usuario) => app(ReanudarTramite::class)($record->id, $usuario),
                'Observación levantada',
            ))
            ->after(fn (Tramite $record): Tramite => $record->refresh());
    }

    public static function cerrar(): Action
    {
        return Action::make('cerrar')
            ->label('Cerrar sin atender')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->authorize('gestionar')
            ->visible(fn (Tramite $record): bool => ! $record->estado->terminado())
            ->modalHeading('Cerrar el trámite sin atenderlo')
            ->modalDescription(fn (Tramite $record): string => "No se ejecuta «{$record->accion_final->etiqueta()}». El trámite no se elimina: queda cerrado en el historial y el estudiante recibe un correo con el motivo. Si tenía un pago aplicado, ese pago no se devuelve ni se usa en otro trámite.")
            ->schema([self::motivo('Motivo del cierre')])
            ->action(fn (Action $action, Tramite $record, array $data) => AccionDeNegocio::ejecutar(
                $action,
                fn (User $usuario) => app(CerrarTramiteSinAtender::class)($record->id, $usuario, (string) $data['motivo']),
                'Trámite cerrado sin atender',
            ))
            ->after(fn (Tramite $record): Tramite => $record->refresh());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function resolucion(array $data): DatosDeResolucion
    {
        return new DatosDeResolucion(
            nota: is_scalar($data['nota'] ?? null) ? (string) $data['nota'] : null,
            cicloId: is_numeric($data['ciclo_id'] ?? null) ? (int) $data['ciclo_id'] : null,
            comentario: is_string($data['comentario'] ?? null) ? $data['comentario'] : null,
            fechaExamen: filled($data['fecha_examen'] ?? null) ? CarbonImmutable::parse((string) $data['fecha_examen']) : null,
        );
    }

    /**
     * @return list<DatePicker|Select|TextInput|Textarea>
     */
    private static function datosAlFinalizar(Tramite $record): array
    {
        $hoy = CarbonImmutable::today('America/Lima')->toDateString();

        return match ($record->accion_final) {
            AccionFinal::Traslado => [Select::make('grupo_destino')->label('Grupo de destino')->options(self::gruposDeDestino($record))->required()],
            AccionFinal::Suficiencia => [
                DatePicker::make('fecha_examen')->label('Fecha del examen')->required()
                    ->default(min($record->examen_en?->setTimezone('America/Lima')->toDateString() ?? $hoy, $hoy))->maxDate($hoy),
                TextInput::make('nota')->label('Nota del examen')->helperText('De 0 a 20. Si aprueba según el esquema de evaluación vigente, se registran los ciclos del nivel, se habilita el siguiente nivel y se emite la constancia de suficiencia.')
                    ->numeric()->minValue(0)->maxValue(20)->step(0.01)->required(),
            ],
            AccionFinal::Reclasificacion => [
                Select::make('ciclo_id')->label('Ciclo asignado')->helperText('Se habilita este ciclo (puede ser menor al actual) y los ciclos anteriores se registran como aprobados por clasificación.')
                    ->options(ReclasificacionDelTramite::ciclosDe(app(CatalogoDeIdiomas::class), (string) ($record->datos['idioma'] ?? '')))->required(),
            ],
            AccionFinal::Resolucion => [self::motivo('Respuesta al estudiante', 'comentario')],
            default => [],
        };
    }

    private static function motivo(string $etiqueta, string $campo = 'motivo'): Textarea
    {
        return Textarea::make($campo)
            ->label($etiqueta)
            ->required()
            ->minLength(5)
            ->maxLength(500)
            ->rows(3)
            ->live(debounce: 400)
            ->hint(fn (?string $state): string => mb_strlen((string) $state).' / 500');
    }

    private static function puedeAvanzar(Tramite $record): bool
    {
        return $record->estado === EstadoTramite::EnProceso && $record->condicionDeLaSiguiente() === CondicionDeEtapa::AccionDelPersonal;
    }

    private static function siguienteEsLaUltima(Tramite $record): bool
    {
        return $record->etapa_actual + 1 === count($record->etapas) - 1;
    }

    /**
     * @return array<int, string>
     */
    private static function docentes(Tramite $record): array
    {
        $idioma = collect(app(CatalogoDeIdiomas::class)())->first(fn (IdiomaDelCatalogo $idioma): bool => $idioma->nombre === ($record->datos['idioma'] ?? null));

        return $idioma === null ? [] : app(DocentesHabilitados::class)($idioma->id, NivelCurricular::tryFrom((string) ($record->datos['nivel'] ?? '')) ?? NivelCurricular::Basico);
    }

    /**
     * @return array<int, string>
     */
    private static function gruposDeDestino(Tramite $record): array
    {
        $matricula = app(DocumentoDeMatriculaPorId::class)((int) ($record->datos['matricula_id'] ?? 0));

        return $matricula === null ? [] : app(GruposParaTraslado::class)($matricula->grupo->id);
    }
}
