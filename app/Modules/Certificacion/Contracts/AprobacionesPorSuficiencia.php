<?php

declare(strict_types=1);

namespace App\Modules\Certificacion\Contracts;

use App\Modules\Academico\Enums\NivelCurricular;
use Carbon\CarbonImmutable;

interface AprobacionesPorSuficiencia
{
    /**
     * Records every active cycle of the level as passed by proficiency with the exam grade, except cycles an acta already graded; idempotent.
     *
     * @param  CarbonImmutable  $fecha  day of the exam
     * @return int cycles recorded now
     */
    public function __invoke(int $personaId, string $idioma, NivelCurricular $nivel, string $nota, CarbonImmutable $fecha, int $tramiteId, int $usuarioId): int;
}
