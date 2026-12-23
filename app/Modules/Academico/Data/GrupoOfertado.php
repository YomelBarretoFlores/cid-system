<?php

declare(strict_types=1);

namespace App\Modules\Academico\Data;

use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Horario;
use App\Shared\Ui\Formato;

// Public view of a group: no room, virtual link or teacher.
final readonly class GrupoOfertado
{
    /**
     * @param  list<string>  $horario
     * @param  list<array{dias: string, hora: string}>  $bloques  the same schedule split into days and hours
     */
    public function __construct(
        public string $idioma,
        public int $cicloNumero,
        public string $nivel,
        public string $modalidad,
        public bool $esAcelerado,
        public array $horario,
        public int $vacantes,
        public bool $abierto,
        public array $bloques,
        public ?int $cicloNumeroHasta = null,
    ) {}

    public static function desde(Grupo $grupo): self
    {
        $sesiones = array_values($grupo->horarios->map(fn (Horario $horario): SesionDeClase => SesionDeClase::desde($horario))->all());

        return new self(
            idioma: $grupo->ciclo->idioma->nombre,
            cicloNumero: $grupo->ciclo->numero,
            nivel: $grupo->ciclo->nivel->etiqueta(),
            modalidad: $grupo->modalidadDeDictado->nombre,
            esAcelerado: $grupo->es_acelerado,
            horario: SesionDeClase::compactar($sesiones),
            vacantes: max(0, $grupo->vacantes_disponibles),
            abierto: $grupo->estado === EstadoGrupo::Abierto,
            bloques: SesionDeClase::agrupar($sesiones),
            cicloNumeroHasta: $grupo->cicloHasta?->numero,
        );
    }

    // «Ciclo 1», «Ciclos 1 y 2» (accelerated) or «Ciclos 1 a 10» (whole level).
    public function etiquetaDeCiclos(bool $enRomanos = false): string
    {
        return Formato::ciclos($this->cicloNumero, $this->cicloNumeroHasta, $enRomanos);
    }
}
