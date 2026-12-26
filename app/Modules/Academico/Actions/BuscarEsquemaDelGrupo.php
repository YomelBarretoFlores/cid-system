<?php

declare(strict_types=1);

namespace App\Modules\Academico\Actions;

use App\Modules\Academico\Contracts\EsquemaDelGrupo;
use App\Modules\Academico\Data\EsquemaDeEvaluacion;
use App\Modules\Academico\Enums\RegimenDeEsquema;
use App\Modules\Academico\Models\EsquemaEvaluacion;
use App\Modules\Academico\Models\Grupo;
use Carbon\CarbonImmutable;

final readonly class BuscarEsquemaDelGrupo implements EsquemaDelGrupo
{
    public function __invoke(int $grupoId): ?EsquemaDeEvaluacion
    {
        $grupo = Grupo::query()->with(['ciclo', 'periodo'])->findOrFail($grupoId);
        $inicio = CarbonImmutable::parse($grupo->periodo->fecha_inicio)->toDateString();

        $esquema = EsquemaEvaluacion::query()
            ->with('componentes')
            ->aplicables($inicio, $grupo->ciclo->idioma_id, $grupo->ciclo->nivel, $grupo->programa_id, RegimenDeEsquema::delGrupo($grupo))
            ->first();

        return $esquema?->aDatos();
    }
}
