<?php

declare(strict_types=1);

namespace App\Modules\Academico\Actions;

use App\Modules\Academico\Contracts\EsquemasDeGrupos;
use App\Modules\Academico\Data\EsquemaDeEvaluacion;
use App\Modules\Academico\Enums\RegimenDeEsquema;
use App\Modules\Academico\Models\EsquemaEvaluacion;
use Illuminate\Support\Facades\DB;

final readonly class BuscarEsquemasDeGrupos implements EsquemasDeGrupos
{
    public function __invoke(array $grupoIds): array
    {
        $aplicable = EsquemaEvaluacion::query()->select('id')
            ->aplicables(DB::raw('p.fecha_inicio'), DB::raw('c.idioma_id'), DB::raw('c.nivel'), DB::raw('g.programa_id'), DB::raw(RegimenDeEsquema::SQL_DEL_GRUPO))
            ->limit(1);
        $esquemaDeGrupo = DB::table('aca_grupos as g')
            ->join('aca_ciclos as c', 'c.id', '=', 'g.ciclo_id')
            ->join('aca_periodos as p', 'p.id', '=', 'g.periodo_id')
            ->joinLateral($aplicable, 'e')
            ->whereIntegerInRaw('g.id', $grupoIds)
            ->pluck('e.id as esquema_id', 'g.id as grupo_id');
        $esquemas = EsquemaEvaluacion::query()->with('componentes')->whereKey($esquemaDeGrupo->unique()->values()->all())->get();

        return $esquemaDeGrupo->map(fn (int $esquemaId): EsquemaDeEvaluacion => $esquemas->findOrFail($esquemaId)->aDatos())->all();
    }
}
