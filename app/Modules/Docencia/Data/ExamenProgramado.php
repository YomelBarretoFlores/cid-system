<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Data;

use Carbon\CarbonImmutable;

final readonly class ExamenProgramado
{
    public function __construct(
        public CarbonImmutable $fecha,
        public int $docenteId,
        public string $docente,
        public ?string $registro,
    ) {}

    /**
     * The four columns every request with an exam keeps; the teacher's name is a copy, so it still reads after the teacher leaves.
     *
     * @return array{examen_en: CarbonImmutable, examen_docente_id: int, examen_docente: string, examen_registro: ?string}
     */
    public function columnas(): array
    {
        return ['examen_en' => $this->fecha, 'examen_docente_id' => $this->docenteId, 'examen_docente' => $this->docente, 'examen_registro' => $this->registro];
    }
}
