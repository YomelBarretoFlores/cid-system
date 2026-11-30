<?php

declare(strict_types=1);

namespace App\Modules\Academico\Actions;

use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Docencia\Contracts\ClasesDictadasDelGrupo;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

final readonly class CambiarEstadoPeriodo
{
    public function __construct(private CambiarEstadoGrupo $cambiarEstadoGrupo, private ClasesDictadasDelGrupo $clasesDictadasDelGrupo) {}

    /**
     * @param  bool  $antesDelInicio  the user confirmed starting classes before the period start date
     */
    public function __invoke(int $periodoId, EstadoPeriodo $destino, bool $antesDelInicio = false): Periodo
    {
        return Transaccion::ejecutar(function () use ($periodoId, $destino, $antesDelInicio): Periodo {
            $periodo = Periodo::query()->whereKey($periodoId)->lockForUpdate()->firstOrFail();

            if ($periodo->estado === $destino) {
                return $periodo;
            }

            $periodo->estado->asegurarTransicionA($destino);

            match (true) {
                $destino === EstadoPeriodo::EnCurso => $this->iniciarClases($periodo, $antesDelInicio),
                $destino === EstadoPeriodo::Cerrado => $this->cerrarGrupos($periodo),
                $periodo->estado === EstadoPeriodo::EnCurso => $this->volverAMatricula($periodo),
                default => null,
            };

            $periodo->update(['estado' => $destino]);

            return $periodo;
        });
    }

    public static function empiezaDespuesDeHoy(Periodo $periodo): bool
    {
        return $periodo->fecha_inicio->toDateString() > CarbonImmutable::today('America/Lima')->toDateString();
    }

    private function asegurarFechaDeInicio(Periodo $periodo): void
    {
        if (self::empiezaDespuesDeHoy($periodo)) {
            throw new ReglaDeNegocioIncumplida("Las clases del periodo {$periodo->nombre} empiezan el {$periodo->fecha_inicio->format('d/m/Y')}. Para iniciarlas antes hay que confirmarlo.");
        }
    }

    private function iniciarClases(Periodo $periodo, bool $antesDelInicio): void
    {
        if (! $antesDelInicio) {
            $this->asegurarFechaDeInicio($periodo);
        }

        $this->cerrarGruposCompletos($periodo);
    }

    // Undoes an early start: with the groups locked (the lock class recording takes) no class may exist yet; the period reopens first, since a group only reopens in a period with enrollment open.
    private function volverAMatricula(Periodo $periodo): void
    {
        /** @var Collection<int, Grupo> $grupos */
        $grupos = Grupo::query()->where('periodo_id', $periodo->id)->orderBy('id')->lockForUpdate()->get();
        $conClases = $grupos->filter(fn (Grupo $grupo): bool => ($this->clasesDictadasDelGrupo)($grupo->id))->sortBy('codigo')->pluck('codigo');

        if ($conClases->isNotEmpty()) {
            $sujeto = $conClases->count() === 1 ? "el grupo {$conClases->first()} ya tiene" : "los grupos {$conClases->implode(', ')} ya tienen";

            throw new ReglaDeNegocioIncumplida("No se puede volver a matrícula abierta en el periodo {$periodo->nombre}: {$sujeto} clases registradas.");
        }

        $periodo->update(['estado' => EstadoPeriodo::MatriculaAbierta]);
        $grupos->where('estado', EstadoGrupo::Cerrado)->each(fn (Grupo $grupo): Grupo => ($this->cambiarEstadoGrupo)($grupo->id, EstadoGrupo::Abierto));
    }

    // Starting classes closes enrollment in the groups that reached their minimum; the others stay open for someone to start them anyway or cancel them.
    private function cerrarGruposCompletos(Periodo $periodo): void
    {
        /** @var Collection<int, Grupo> $grupos */
        $grupos = Grupo::query()->where('periodo_id', $periodo->id)->orderBy('id')->lockForUpdate()->get();

        $grupos->filter(fn (Grupo $grupo): bool => $grupo->estado === EstadoGrupo::Abierto && $grupo->matriculados >= $grupo->cupo_minimo)
            ->each(fn (Grupo $grupo): Grupo => ($this->cambiarEstadoGrupo)($grupo->id, EstadoGrupo::Cerrado));
    }

    private function cerrarGrupos(Periodo $periodo): void
    {
        // Period row first, then its groups in ID order, the order every group change of the period follows.
        /** @var Collection<int, Grupo> $grupos */
        $grupos = Grupo::query()->where('periodo_id', $periodo->id)->orderBy('id')->lockForUpdate()->get();
        $abiertos = $grupos->where('estado', EstadoGrupo::Abierto)->sortBy('codigo')->pluck('codigo');

        if ($abiertos->isNotEmpty()) {
            throw new ReglaDeNegocioIncumplida("No se puede cerrar el periodo {$periodo->nombre} mientras tenga grupos abiertos: {$abiertos->implode(', ')}. Ciérralos o cancélalos antes.");
        }

        foreach ($grupos as $grupo) {
            match ($grupo->estado) {
                EstadoGrupo::Cerrado => ($this->cambiarEstadoGrupo)($grupo->id, EstadoGrupo::Finalizado),
                EstadoGrupo::Programado => ($this->cambiarEstadoGrupo)($grupo->id, EstadoGrupo::Cancelado),
                default => null,
            };
        }
    }
}
