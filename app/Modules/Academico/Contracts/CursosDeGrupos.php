<?php

declare(strict_types=1);

namespace App\Modules\Academico\Contracts;

use App\Modules\Academico\Data\DatosDelCurso;

interface CursosDeGrupos
{
    /**
     * @param  list<int>  $grupoIds
     * @return array<int, DatosDelCurso>
     */
    public function __invoke(array $grupoIds): array;
}
