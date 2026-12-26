<?php

declare(strict_types=1);

namespace App\Modules\Matricula\Contracts;

use App\Modules\Matricula\Data\EstudianteDelGrupo;

interface EstudiantesDeGrupos
{
    /**
     * Active enrollments of each group, as EstudiantesDelGrupo returns them.
     *
     * @param  list<int>  $grupoIds
     * @return array<int, list<EstudianteDelGrupo>> group id => students, only for groups with any
     */
    public function __invoke(array $grupoIds): array;
}
