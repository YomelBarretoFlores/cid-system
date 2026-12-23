<?php

declare(strict_types=1);

namespace App\Modules\Certificacion\Data;

use App\Modules\Certificacion\Enums\EstadoFinal;
use App\Shared\Ui\Formato;

final readonly class FilaDeLaBoleta
{
    public function __construct(
        public int $matriculaId,
        public string $grupoCodigo,
        public string $idioma,
        public int $cicloNumero,
        public string $cicloNombre,
        public int $horasLectivas,
        public ?string $promedio,
        public ?EstadoFinal $estadoFinal,
        public ?int $cicloNumeroHasta = null,
    ) {}

    // «1», «1 y 2» or «1 a 10».
    public function numerosDeCiclo(): string
    {
        return Formato::tramo((string) $this->cicloNumero, $this->cicloNumeroHasta === null ? null : (string) $this->cicloNumeroHasta, $this->cicloNumeroHasta > $this->cicloNumero + 1);
    }

    public function actaCerrada(): bool
    {
        return $this->estadoFinal instanceof EstadoFinal;
    }

    public function estado(): string
    {
        return $this->estadoFinal?->etiqueta() ?? 'Acta abierta';
    }
}
