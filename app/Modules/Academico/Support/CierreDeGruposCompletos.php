<?php

declare(strict_types=1);

namespace App\Modules\Academico\Support;

use App\Modules\Academico\Actions\CambiarEstadoGrupo;
use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Periodo;
use Illuminate\Database\Eloquent\Collection;

// Closes the open groups that reached their minimum; the others stay open for someone to start them anyway or cancel them. The caller holds the lock of the period.
final readonly class CierreDeGruposCompletos
{
    public function __construct(private CambiarEstadoGrupo $cambiarEstadoGrupo) {}

    public function __invoke(Periodo $periodo): void
    {
        /** @var Collection<int, Grupo> $grupos */
        $grupos = Grupo::query()->where('periodo_id', $periodo->id)->orderBy('id')->lockForUpdate()->get();

        $grupos->filter(fn (Grupo $grupo): bool => $grupo->estado === EstadoGrupo::Abierto && $grupo->matriculados >= $grupo->cupo_minimo)
            ->each(fn (Grupo $grupo): Grupo => ($this->cambiarEstadoGrupo)($grupo->id, EstadoGrupo::Cerrado));
    }
}
