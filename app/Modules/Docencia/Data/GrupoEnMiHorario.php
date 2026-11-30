<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Data;

final readonly class GrupoEnMiHorario
{
    /**
     * @param  list<string>  $horario  compact lines such as "Lun · Mié, 07:00–08:30"
     */
    public function __construct(
        public string $numero,
        public int $color,
        public string $codigo,
        public string $curso,
        public string $aula,
        public array $horario,
    ) {}
}
