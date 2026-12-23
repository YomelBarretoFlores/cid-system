<?php

declare(strict_types=1);

namespace App\Modules\Academico\Data;

final readonly class IdiomaDelCatalogo
{
    /**
     * @param  array<int, string>  $ciclos  cycle id => "Ciclo 6 (Intermedio)", in study order
     * @param  array<int, int>  $horasPorCiclo  cycle id => teaching hours of the cycle
     * @param  list<int>  $ciclosInactivos  ids of the cycles no longer offered
     */
    public function __construct(
        public int $id,
        public string $nombre,
        public bool $activo,
        public array $ciclos,
        public array $horasPorCiclo = [],
        public string $curriculo = '01',
        public array $ciclosInactivos = [],
    ) {}

    /**
     * The next cycle still offered after the given one, in study order.
     */
    public function siguienteActivo(int $cicloId): ?int
    {
        $orden = array_keys($this->ciclos);
        $posicion = array_search($cicloId, $orden, true);

        return $posicion === false ? null : array_first(array_diff(array_slice($orden, $posicion + 1), $this->ciclosInactivos));
    }
}
