<?php

declare(strict_types=1);

namespace App\Modules\Matricula\Actions;

use App\Modules\Matricula\Contracts\EstudiantesDeGrupos;
use App\Modules\Matricula\Contracts\EstudiantesDelGrupo;

final readonly class ListarEstudiantesDelGrupo implements EstudiantesDelGrupo
{
    public function __construct(private EstudiantesDeGrupos $estudiantesDeGrupos) {}

    public function __invoke(int $grupoId): array
    {
        return ($this->estudiantesDeGrupos)([$grupoId])[$grupoId] ?? [];
    }
}
