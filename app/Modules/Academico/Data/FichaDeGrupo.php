<?php

declare(strict_types=1);

namespace App\Modules\Academico\Data;

use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Horario;
use App\Shared\Ui\Formato;
use Carbon\CarbonImmutable;

final readonly class FichaDeGrupo
{
    public const array RELACIONES = ['ciclo.idioma', 'cicloHasta', 'modalidadDeDictado', 'periodo', 'programa', 'aula', 'horarios'];

    /**
     * @param  list<string>  $horarios
     * @param  list<SesionDeClase>  $sesiones
     */
    public function __construct(
        public int $id,
        public string $codigo,
        public string $idioma,
        public int $cicloNumero,
        public string $nivel,
        public string $modalidad,
        public bool $esAcelerado,
        public int $periodoId,
        public string $periodo,
        public array $horarios,
        public ?string $aula,
        public ?string $enlaceVirtual,
        public int $vacantesDisponibles,
        public array $sesiones,
        public ?string $aulaCodigo,
        public string $programa,
        public ?int $cicloNumeroHasta = null,
        public string $curriculo = '01',
        public string $cicloNombre = '',
        public bool $enLinea = false,
        public ?CarbonImmutable $clasesDesde = null,
    ) {}

    public static function desde(Grupo $grupo): self
    {
        return new self(
            id: $grupo->id,
            codigo: $grupo->codigo,
            idioma: $grupo->ciclo->idioma->nombre,
            cicloNumero: $grupo->ciclo->numero,
            nivel: $grupo->ciclo->nivel->etiqueta(),
            modalidad: $grupo->modalidadDeDictado->nombre,
            esAcelerado: $grupo->es_acelerado,
            periodoId: $grupo->periodo_id,
            periodo: $grupo->periodo->nombre,
            horarios: array_values($grupo->horarios->map(fn (Horario $horario): string => $horario->descripcion)->all()),
            aula: $grupo->aula === null ? null : "{$grupo->aula->codigo} · {$grupo->aula->nombre}",
            enlaceVirtual: $grupo->enlace_virtual,
            vacantesDisponibles: max(0, $grupo->vacantes_disponibles),
            sesiones: array_values($grupo->horarios->map(fn (Horario $horario): SesionDeClase => SesionDeClase::desde($horario))->all()),
            aulaCodigo: $grupo->aula?->codigo,
            programa: $grupo->programa->nombre,
            cicloNumeroHasta: $grupo->cicloHasta?->numero,
            curriculo: $grupo->ciclo->idioma->curriculo,
            cicloNombre: $grupo->ciclo->nombre,
            enLinea: $grupo->aula === null && ($grupo->enlace_virtual !== null || ! $grupo->modalidadDeDictado->usa_aula),
            clasesDesde: $grupo->periodo->fecha_inicio,
        );
    }

    public function clasesIniciadas(): bool
    {
        return $this->clasesDesde instanceof CarbonImmutable && $this->clasesDesde->toDateString() <= CarbonImmutable::today('America/Lima')->toDateString();
    }

    // Where the group meets; an online group says so even when its teacher shares a new link for each class.
    public function lugar(string $enLinea = 'Virtual', string $sinAula = 'Por asignar'): string
    {
        return $this->aula ?? ($this->enLinea ? $enLinea : $sinAula);
    }

    /**
     * @return list<string>
     */
    public function horarioCompacto(): array
    {
        return SesionDeClase::compactar($this->sesiones);
    }

    // Short schedule for one-line lists: days and start time only, as «Lun-Mié-Vie 07:00».
    public function horarioCorto(): string
    {
        return implode(' / ', array_map(fn (array $bloque): string => str_replace(' · ', '-', $bloque['dias']).' '.substr($bloque['hora'], 0, 5), SesionDeClase::agrupar($this->sesiones)));
    }

    // «Ciclo 1», «Ciclos 1 y 2» (accelerated) or «Ciclos 1 a 10» (whole level).
    public function etiquetaDeCiclos(bool $enRomanos = false): string
    {
        return Formato::ciclos($this->cicloNumero, $this->cicloNumeroHasta, $enRomanos);
    }
}
