<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Contracts;

use App\Modules\Docencia\Data\AsistenciaDelEstudiante;

interface AsistenciaDeMatricula
{
    // The classes with the enrollment's attendance, oldest first, with the classes the group's schedule programs in the whole period and how many were not given.
    public function __invoke(int $matriculaId, int $grupoId): AsistenciaDelEstudiante;
}
