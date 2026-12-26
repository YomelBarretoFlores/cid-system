<?php

declare(strict_types=1);

namespace App\Modules\Academico\Contracts;

use App\Modules\Academico\Data\EsquemaDeEvaluacion;

interface EsquemasDeGrupos
{
    /**
     * The scheme EsquemaDelGrupo finds for each group, in a fixed number of queries.
     *
     * @param  list<int>  $grupoIds
     * @return array<int, EsquemaDeEvaluacion> group id => scheme, only for groups with one
     */
    public function __invoke(array $grupoIds): array;
}
