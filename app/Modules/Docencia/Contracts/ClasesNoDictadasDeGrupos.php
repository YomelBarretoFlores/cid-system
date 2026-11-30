<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Contracts;

use App\Modules\Academico\Data\HorarioDeGrupo;

interface ClasesNoDictadasDeGrupos
{
    /**
     * @param  list<HorarioDeGrupo>  $grupos
     * @return array<int, int> group id => classes of the period past their late-registration deadline with no record, for every group given
     */
    public function __invoke(array $grupos): array;
}
