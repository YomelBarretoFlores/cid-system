<?php

declare(strict_types=1);

namespace App\Modules\Certificacion\Actions;

use App\Modules\Academico\Contracts\CursoDelGrupo;
use App\Modules\Academico\Data\DatosDelCurso;
use App\Modules\Certificacion\Contracts\BoletaDeNotas;
use App\Modules\Certificacion\Data\FilaDeLaBoleta;
use App\Modules\Certificacion\Data\NotaDelHistorial;
use App\Modules\Certificacion\Support\HistorialDeNotas;

// A closed acta gives the grade of each cycle with the course as it was closed; otherwise the current course and no grade yet.
final readonly class ArmarBoletaDeNotas implements BoletaDeNotas
{
    public function __construct(private CursoDelGrupo $cursoDelGrupo) {}

    public function __invoke(array $grupoPorMatricula): array
    {
        $cerradas = HistorialDeNotas::deMatriculas(array_keys($grupoPorMatricula));
        $filas = [];

        foreach ($grupoPorMatricula as $matriculaId => $grupoId) {
            $filas = [...$filas, ...(isset($cerradas[$matriculaId]) ? array_map($this->cerrada(...), $cerradas[$matriculaId]) : $this->abierta($matriculaId, $grupoId))];
        }

        return $filas;
    }

    private function cerrada(NotaDelHistorial $nota): FilaDeLaBoleta
    {
        return new FilaDeLaBoleta((int) $nota->matriculaId, (string) $nota->grupoCodigo, $nota->idioma, $nota->cicloNumero, $nota->cicloNombre, $nota->horasLectivas, $nota->promedio, $nota->estadoFinal);
    }

    /**
     * @return list<FilaDeLaBoleta>
     */
    private function abierta(int $matriculaId, int $grupoId): array
    {
        $curso = ($this->cursoDelGrupo)($grupoId);

        return $curso instanceof DatosDelCurso
            ? [new FilaDeLaBoleta($matriculaId, $curso->codigo, $curso->idioma, $curso->cicloNumero, $curso->ciclos(), $curso->horasLectivas, null, null, $curso->cicloNumeroHasta)]
            : [];
    }
}
