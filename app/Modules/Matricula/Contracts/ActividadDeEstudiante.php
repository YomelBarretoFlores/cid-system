<?php

declare(strict_types=1);

namespace App\Modules\Matricula\Contracts;

interface ActividadDeEstudiante
{
    /** Whether the person ever studied or tried to: an enrollment, a placement request or a registered payment. */
    public function __invoke(int $personaId): bool;
}
