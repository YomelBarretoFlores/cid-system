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
                ->modalDescription(fn (Periodo $record): string => self::alIniciar($record).(CambiarEstadoPeriodo::empiezaDespuesDeHoy($record)
                    ? " Las clases siguen empezando el {$record->fecha_inicio->format('d/m/Y')}."
                    : ''))
                ->after(fn (Periodo $record) => self::avisarGruposAbiertos($record)),
            self::transicion('volverAMatricula', EstadoPeriodo::MatriculaAbierta, 'Volver a matrícula abierta', 'Matrícula abierta otra vez')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->visible(fn (Periodo $record): bool => $record->estado === EstadoPeriodo::EnCurso)
                ->modalDescription('La matrícula se abre otra vez y los grupos cerrados vuelven a recibir matrículas. Solo si ningún grupo tiene clases registradas.'),
            self::transicion('cerrar', EstadoPeriodo::Cerrado, 'Cerrar periodo', 'Periodo cerrado')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('warning')
                ->modalDescription('Un periodo cerrado no puede volver a abrirse. Sus grupos cerrados, y los abiertos que llegaron a su cupo mínimo, pasan a Finalizado; los programados se cancelan.'),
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

    private static function alIniciar(Periodo $periodo): string
    {
        return $periodo->matriculaTerminada()
            ? 'Los grupos que llegaron a su cupo mínimo pasan a Cerrado.'
            : "La matrícula sigue abierta hasta el {$periodo->finDeMatricula()->format('d/m/Y')}; al terminar, los grupos que llegaron a su cupo mínimo pasan a Cerrado.";
    }

    // A group below its minimum is a decision for staff: start it anyway or cancel it.
    private static function avisarGruposAbiertos(Periodo $periodo): void
    {
        if ($periodo->refresh()->estado !== EstadoPeriodo::EnCurso) {
            return;
        }

        $abiertos = Grupo::query()->where('periodo_id', $periodo->id)->where('estado', EstadoGrupo::Abierto)->whereColumn('matriculados', '<', 'cupo_minimo')->orderBy('codigo')->get(['codigo', 'matriculados', 'cupo_minimo']);

        if ($abiertos->isEmpty()) {
            return;
        }

        $lista = $abiertos->map(fn (Grupo $grupo): string => "{$grupo->codigo} ({$grupo->matriculados} de {$grupo->cupo_minimo})")->implode(', ');
        Notification::make()->warning()->persistent()
            ->title($periodo->matriculaTerminada()
                ? "Quedaron abiertos por no llegar a su cupo mínimo: {$lista}. Ciérralos para iniciarlos de todas formas, o cancélalos."
                : "Aún no llegan a su cupo mínimo: {$lista}. Siguen recibiendo matrículas hasta el {$periodo->finDeMatricula()->format('d/m/Y')}.")
            ->send();
    }
}
