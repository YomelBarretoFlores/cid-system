<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Data;

use App\Shared\Support\Horario\FranjaDelHorario;
use Carbon\CarbonImmutable;

// One period of the teacher's week: the groups numbered and colored like the student's schedule, and the grid.
final readonly class HorarioDelDocente
{
    /**
     * @param  array<int, string>  $dias  day name by ISO day of week
     * @param  list<FranjaDelHorario>  $franjas
     * @param  list<GrupoEnMiHorario>  $grupos
     */
    public function __construct(
        public string $periodo,
        public CarbonImmutable $desde,
        public CarbonImmutable $hasta,
        public array $dias,
        public array $franjas,
        public array $grupos,
    ) {}
}
