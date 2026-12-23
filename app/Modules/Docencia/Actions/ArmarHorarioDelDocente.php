<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Actions;

use App\Modules\Academico\Data\HorarioDeGrupo;
use App\Modules\Academico\Data\SesionDeClase;
use App\Modules\Docencia\Data\GrupoEnMiHorario;
use App\Modules\Docencia\Data\HorarioDelDocente;
use App\Shared\Support\Horario\CeldaDelHorario;
use App\Shared\Support\Horario\CuadriculaDelHorario;

// "Mi horario" of the teacher portal: the groups in charge, one week grid per period, earliest period first.
final readonly class ArmarHorarioDelDocente
{
    public function __construct(private ListarGruposDelDocente $listarGrupos, private CuadriculaDelHorario $cuadricula) {}

    /**
     * @return list<HorarioDelDocente>
     */
    public function __invoke(int $docenteId): array
    {
        return array_values(collect(($this->listarGrupos)($docenteId))
            ->groupBy(fn (HorarioDeGrupo $grupo): int => $grupo->periodoId)
            ->map(fn ($grupos): HorarioDelDocente => $this->periodo(array_values($grupos->sortBy('codigo')->all())))
            ->sortBy(fn (HorarioDelDocente $horario): string => $horario->desde->toDateString())
            ->all());
    }

    /**
     * @param  list<HorarioDeGrupo>  $grupos  of one period, by code
     */
    private function periodo(array $grupos): HorarioDelDocente
    {
        $fichas = [];
        $clases = [];

        foreach ($grupos as $indice => $grupo) {
            $numero = sprintf('%02d', $indice + 1);
            $aula = $grupo->aulaCodigo ?? 'Sin aula';
            $fichas[] = new GrupoEnMiHorario($numero, $indice + 1, $grupo->codigo, "{$grupo->idioma} · {$grupo->etiquetaDeCiclos()} ({$grupo->nivel->etiqueta()})", $aula, SesionDeClase::compactar($grupo->sesiones));
            $celda = new CeldaDelHorario($numero, $aula, $indice + 1);
            array_push($clases, ...array_map(fn (SesionDeClase $sesion): array => [$celda, $sesion], $grupo->sesiones));
        }

        return new HorarioDelDocente($grupos[0]->periodo, $grupos[0]->periodoInicio, $grupos[0]->periodoFin, $this->cuadricula->dias($clases), $this->cuadricula->franjas($clases), $fichas);
    }
}
