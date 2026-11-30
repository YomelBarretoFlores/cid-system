<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Data;

use App\Modules\Docencia\Enums\EstadoDeSesion;
use Carbon\CarbonImmutable;

// One class of the period on the student's attendance sheet; weeks count from the week the period starts.
final readonly class SesionDeAsistencia
{
    public function __construct(
        public CarbonImmutable $fecha,
        public int $semana,
        public EstadoDeSesion $estado,
    ) {}
}
