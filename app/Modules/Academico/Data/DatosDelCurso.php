<?php

declare(strict_types=1);

namespace App\Modules\Academico\Data;

use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Academico\Models\Grupo;
use App\Shared\Ui\Formato;
use Carbon\CarbonImmutable;

final readonly class DatosDelCurso
{
    public const array RELACIONES = ['ciclo.idioma', 'cicloHasta', 'periodo', 'programa'];

    /**
     * @param  list<array{numero: int, nombre: string, horas: int}>|null  $cubiertos  every cycle of a whole-level group; null for the others
     */
    public function __construct(
        public int $grupoId,
        public string $codigo,
        public EstadoGrupo $estado,
        public string $idioma,
        public NivelCurricular $nivel,
        public int $cicloNumero,
        public string $cicloNombre,
        public int $horasLectivas,
        public int $periodoId,
        public string $periodo,
        public CarbonImmutable $fechaInicio,
        public ?CarbonImmutable $actasInicio,
        public ?CarbonImmutable $actasFin,
        public string $programa,
        public ?int $cicloNumeroHasta = null,
        public ?string $cicloNombreHasta = null,
        public ?int $horasLectivasHasta = null,
        public ?array $cubiertos = null,
    ) {}

    public static function desde(Grupo $grupo): self
    {
        $periodo = $grupo->periodo;
        $hasta = $grupo->cicloHasta;
        $cubiertos = $grupo->ciclosDelNivel();

        return new self(
            grupoId: $grupo->id,
            codigo: $grupo->codigo,
            estado: $grupo->estado,
            idioma: $grupo->ciclo->idioma->nombre,
            nivel: $grupo->ciclo->nivel,
            cicloNumero: $grupo->ciclo->numero,
            cicloNombre: $grupo->ciclo->nombre,
            horasLectivas: $cubiertos === null ? $grupo->ciclo->horas_lectivas + ($hasta->horas_lectivas ?? 0) : array_sum(array_column($cubiertos, 'horas')),
            periodoId: $periodo->id,
            periodo: $periodo->nombre,
            fechaInicio: CarbonImmutable::parse($periodo->fecha_inicio->toDateString(), 'America/Lima'),
            actasInicio: $periodo->actas_inicio === null ? null : CarbonImmutable::parse($periodo->actas_inicio->toDateString(), 'America/Lima'),
            actasFin: $periodo->actas_fin === null ? null : CarbonImmutable::parse($periodo->actas_fin->toDateString(), 'America/Lima'),
            programa: $grupo->programa->nombre,
            cicloNumeroHasta: $hasta?->numero,
            cicloNombreHasta: $hasta?->nombre,
            horasLectivasHasta: $hasta?->horas_lectivas,
            cubiertos: $cubiertos,
        );
    }

    // An accelerated group covers its cycle and the next one; a whole-level group, every cycle of the level.
    public function ciclos(): string
    {
        return Formato::tramo($this->cicloNombre, $this->cicloNombreHasta, $this->cubiertos !== null);
    }

    public function etiquetaDelCiclo(): string
    {
        return Formato::ciclos($this->cicloNumero, $this->cicloNumeroHasta);
    }

    public function admiteActasEl(CarbonImmutable $momento): bool
    {
        if (! $this->actasInicio instanceof CarbonImmutable || ! $this->actasFin instanceof CarbonImmutable) {
            return false;
        }

        $dia = $momento->setTimezone('America/Lima')->toDateString();

        return $dia >= $this->actasInicio->toDateString() && $dia <= $this->actasFin->toDateString();
    }
}
