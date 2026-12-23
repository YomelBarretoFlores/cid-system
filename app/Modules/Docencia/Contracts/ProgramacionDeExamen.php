<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Contracts;

use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Docencia\Data\ExamenProgramado;
use Carbon\CarbonImmutable;

// Placement, reclassification and proficiency exams are scheduled under the same rules, whichever module keeps the request.
interface ProgramacionDeExamen
{
    /**
     * @param  CarbonImmutable  $fecha  day and time of the exam
     * @param  ?string  $registro  register or report number the office files the exam under
     */
    public function __invoke(int $idiomaId, ?NivelCurricular $nivel, CarbonImmutable $fecha, int $docenteId, ?string $registro): ExamenProgramado;
}
