<?php

declare(strict_types=1);

namespace App\Modules\Academico\Actions;

use App\Modules\Academico\Contracts\CursosDeGrupos;
use App\Modules\Academico\Data\DatosDelCurso;
use App\Modules\Academico\Models\Grupo;

final readonly class DescribirCursosDeGrupos implements CursosDeGrupos
{
    public function __invoke(array $grupoIds): array
    {
        return Grupo::query()->with(DatosDelCurso::RELACIONES)->whereKey($grupoIds)->get()
            ->mapWithKeys(fn (Grupo $grupo): array => [$grupo->id => DatosDelCurso::desde($grupo)])
            ->all();
    }
}
