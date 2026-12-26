<?php

declare(strict_types=1);

namespace App\Modules\Academico\Actions;

use App\Modules\Academico\Contracts\GruposDelPeriodo;
use App\Modules\Academico\Models\Grupo;

final readonly class ListarGruposDelPeriodo implements GruposDelPeriodo
{
    public function __invoke(int $periodoId): array
    {
        return array_values(array_map(intval(...), Grupo::query()->where('periodo_id', $periodoId)->orderBy('id')->pluck('id')->all()));
    }
}
