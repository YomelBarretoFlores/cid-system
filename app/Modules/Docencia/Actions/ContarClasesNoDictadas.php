<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Actions;

use App\Modules\Academico\Data\HorarioDeGrupo;
use App\Modules\Docencia\Contracts\ClasesNoDictadasDeGrupos;
use App\Modules\Docencia\Support\ClasesNoDictadas;

final readonly class ContarClasesNoDictadas implements ClasesNoDictadasDeGrupos
{
    public function __invoke(array $grupos): array
    {
        $noDictadas = ClasesNoDictadas::de($grupos);

        return array_combine(
            array_map(fn (HorarioDeGrupo $grupo): int => $grupo->grupoId, $grupos),
            array_map(fn (HorarioDeGrupo $grupo): int => count($noDictadas[$grupo->grupoId] ?? []), $grupos),
        );
    }
}
