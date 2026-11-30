<?php

declare(strict_types=1);

namespace App\Modules\Academico\Filament\Resources\Periodos\Actions;

use App\Modules\Academico\Actions\CambiarEstadoPeriodo;
use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Periodo;
use App\Shared\Support\Filament\AccionDeNegocio;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final class AccionesDePeriodo
{
    private const string AL_INICIAR = 'El periodo pasa a En curso: la matrícula se cerrará y los grupos que llegaron a su cupo mínimo dejan de recibir matrículas (pasan a Cerrado). Si nadie lo pulsa, el sistema lo inicia solo en la fecha de inicio de clases.';

    /**
     * @return list<Action>
     */
    public static function cambiosDeEstado(): array
    {
        return [
            self::transicion('abrirMatricula', EstadoPeriodo::MatriculaAbierta, 'Abrir matrícula', 'Matrícula abierta')
                ->icon(Heroicon::OutlinedLockOpen)
                ->color('success')
                ->modalDescription('Los estudiantes podrán matricularse en los grupos abiertos de este periodo.')
                ->visible(fn (Periodo $record): bool => $record->estado === EstadoPeriodo::Planificado),
            self::transicion('iniciarClases', EstadoPeriodo::EnCurso, 'Iniciar periodo', 'Periodo en curso')
                ->icon(Heroicon::OutlinedPlay)
                ->color('info')
                ->modalDescription(fn (Periodo $record): string => CambiarEstadoPeriodo::empiezaDespuesDeHoy($record)
                    ? self::AL_INICIAR." Las clases siguen empezando el {$record->fecha_inicio->format('d/m/Y')}, según el calendario del periodo; para adelantarlas, cambie la fecha de inicio de clases."
                    : self::AL_INICIAR)
                ->after(fn (Periodo $record) => self::avisarGruposAbiertos($record)),
            self::transicion('volverAMatricula', EstadoPeriodo::MatriculaAbierta, 'Volver a matrícula abierta', 'Matrícula abierta otra vez')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->visible(fn (Periodo $record): bool => $record->estado === EstadoPeriodo::EnCurso)
                ->modalDescription('Deshace el inicio del periodo: la matrícula se abre otra vez y los grupos cerrados vuelven a recibir matrículas. Solo se puede mientras ningún grupo del periodo tenga clases registradas. La tarea automática no lo vuelve a iniciar después de su fecha de inicio: inícielo con «Iniciar periodo».'),
            self::transicion('cerrar', EstadoPeriodo::Cerrado, 'Cerrar periodo', 'Periodo cerrado')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('warning')
                ->modalDescription('Un periodo cerrado no puede volver a abrirse. Sus grupos cerrados pasan a Finalizado y los programados se cancelan.'),
        ];
    }

    private static function transicion(string $nombre, EstadoPeriodo $destino, string $etiqueta, string $exito): Action
    {
        return Action::make($nombre)
            ->label($etiqueta)
            ->authorize('cambiarEstado')
            ->visible(fn (Periodo $record): bool => $record->estado->puedeTransitarA($destino))
            ->requiresConfirmation()
            ->action(fn (Action $action, Periodo $record) => AccionDeNegocio::ejecutar(
                $action,
                fn (): Periodo => app(CambiarEstadoPeriodo::class)($record->id, $destino, antesDelInicio: CambiarEstadoPeriodo::empiezaDespuesDeHoy($record)),
                $exito,
            ))
            ->after(fn (Periodo $record): Periodo => $record->refresh());
    }

    // A group below its minimum is a decision for staff: start it anyway or cancel it.
    private static function avisarGruposAbiertos(Periodo $periodo): void
    {
        if ($periodo->refresh()->estado !== EstadoPeriodo::EnCurso) {
            return;
        }

        $abiertos = Grupo::query()->where('periodo_id', $periodo->id)->where('estado', EstadoGrupo::Abierto)->orderBy('codigo')->get(['codigo', 'matriculados', 'cupo_minimo']);

        if ($abiertos->isEmpty()) {
            return;
        }

        $lista = $abiertos->map(fn (Grupo $grupo): string => "{$grupo->codigo} ({$grupo->matriculados} de {$grupo->cupo_minimo})")->implode(', ');
        Notification::make()->warning()->persistent()
            ->title("Quedaron abiertos por no llegar a su cupo mínimo: {$lista}. Ciérralos para iniciarlos de todas formas, o cancélalos.")
            ->send();
    }
}
