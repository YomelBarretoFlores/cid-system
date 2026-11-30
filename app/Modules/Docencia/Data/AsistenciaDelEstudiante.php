<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Data;

use App\Modules\Docencia\Enums\EstadoAsistencia;

// Percentages are whole numbers rounded half up.
final readonly class AsistenciaDelEstudiante
{
    public int $dictadas;

    public int $presentes;

    public int $faltas;

    /**
     * @param  list<AsistenciaDeClase>  $clases
     * @param  list<SesionDeAsistencia>  $sesiones  every class of the period since the enrollment, oldest first
     */
    public function __construct(
        public array $clases,
        public int $programadas,
        public int $noDictadas,
        public array $sesiones = [],
    ) {
        $this->dictadas = count($clases);
        $this->presentes = $this->contar(EstadoAsistencia::Presente);
        $this->faltas = $this->contar(EstadoAsistencia::Falta);
    }

    public function porcentajeSobreDictadas(): ?int
    {
        return $this->porcentajeDePresentes($this->dictadas);
    }

    public function porcentajeDePresentes(int $total): ?int
    {
        return $this->porcentaje($this->presentes, $total);
    }

    public function porcentajeDeFaltas(int $total): ?int
    {
        return $this->porcentaje($this->faltas, $total);
    }

    private function porcentaje(int $cantidad, int $total): ?int
    {
        return $total === 0 ? null : intdiv($cantidad * 200 + $total, $total * 2);
    }

    private function contar(EstadoAsistencia $estado): int
    {
        return count(array_filter($this->clases, fn (AsistenciaDeClase $clase): bool => $clase->efectivo === $estado));
    }
}
