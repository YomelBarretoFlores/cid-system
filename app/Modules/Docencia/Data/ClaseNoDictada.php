<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Data;

use Carbon\CarbonImmutable;

final readonly class ClaseNoDictada
{
    public function __construct(
        public CarbonImmutable $fecha,
        public string $horario,
        public string $grupo,
        public string $docente,
    ) {}
}
