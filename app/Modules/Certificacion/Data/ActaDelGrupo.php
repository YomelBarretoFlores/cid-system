<?php

declare(strict_types=1);

namespace App\Modules\Certificacion\Data;

use App\Modules\Academico\Data\ComponenteDeEvaluacion;
use App\Modules\Academico\Data\NotasCalculadas;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Certificacion\Enums\EstadoActa;
use App\Modules\Certificacion\Models\Acta;
use App\Modules\Certificacion\Models\NotaFinal;
use App\Modules\Docencia\Data\CodigoDeDocente;
use App\Shared\Ui\Formato;
use Carbon\CarbonImmutable;

// The final grade sheet of a group: stored when it was closed, otherwise a preview computed from the pre-acta (estado null).
final readonly class ActaDelGrupo
{
    private const int COLUMNAS_A_TAMANO_NORMAL = 12;

    /**
     * @param  list<ComponenteDeEvaluacion>  $componentes
     * @param  list<FilaDelActa>  $filas
     */
    public function __construct(
        public int $grupoId,
        public ?int $actaId,
        public ?EstadoActa $estado,
        public string $grupoCodigo,
        public string $idioma,
        public NivelCurricular $nivel,
        public int $cicloNumero,
        public string $cicloNombre,
        public string $periodo,
        public int $docenteId,
        public string $docente,
        public int $esquemaId,
        public string $esquema,
        public string $notaMaxima,
        public string $notaMinimaAprobatoria,
        public array $componentes,
        public array $filas,
        public ?CarbonImmutable $validadaEn,
        public ?int $cicloNumeroHasta = null,
        public ?string $cicloNombreHasta = null,
        public bool $cubreNivel = false,
    ) {}

    public static function desde(Acta $acta): self
    {
        $componentes = $acta->componentesDeEvaluacion();

        return new self(
            grupoId: $acta->grupo_id,
            actaId: $acta->id,
            estado: $acta->estado,
            grupoCodigo: $acta->grupo_codigo,
            idioma: $acta->idioma,
            nivel: $acta->nivel,
            cicloNumero: $acta->ciclo_numero,
            cicloNombre: $acta->ciclo_nombre,
            periodo: $acta->periodo,
            docenteId: $acta->docente_id,
            docente: $acta->docente_nombre,
            esquemaId: $acta->esquema_id,
            esquema: $acta->esquema_nombre,
            notaMaxima: $acta->nota_maxima,
            notaMinimaAprobatoria: $acta->nota_minima_aprobatoria,
            componentes: $componentes,
            filas: array_values($acta->notas->sortBy('estudiante_nombre')->map(fn (NotaFinal $nota): FilaDelActa => new FilaDelActa(
                $nota->matricula_id, $nota->persona_id, $nota->estudiante_nombre, $nota->estudiante_documento,
                $nota->notas, $nota->promedio, $nota->estado_final, NotasCalculadas::de($componentes, $nota->notas), $nota->promedio_hasta, $nota->estado_final_hasta,
            ))->all()),
            validadaEn: $acta->validada_en?->setTimezone('America/Lima'),
            cicloNumeroHasta: $acta->ciclo_numero_hasta,
            cicloNombreHasta: $acta->ciclo_nombre_hasta,
            cubreNivel: $acta->ciclos !== null,
        );
    }

    /**
     * The columns shown before the cycle grade; a calculated cycle grade is shown once, from the stored average.
     *
     * @return list<ComponenteDeEvaluacion>
     */
    public function columnas(): array
    {
        return array_values(array_filter($this->componentes, fn (ComponenteDeEvaluacion $componente): bool => $componente->ciclo === null || $componente->esIngresada()));
    }

    /**
     * @return list<ComponenteDeEvaluacion>
     */
    public function columnasIngresadas(): array
    {
        return array_values(array_filter($this->componentes, fn (ComponenteDeEvaluacion $componente): bool => $componente->esIngresada()));
    }

    // Two cycles, each with its grade; a whole-level acta has one grade for all of them.
    public function esAcelerada(): bool
    {
        return $this->cicloNumeroHasta !== null && ! $this->cubreNivel;
    }

    public function ciclos(): string
    {
        return Formato::tramo($this->cicloNombre, $this->cicloNombreHasta, $this->cubreNivel);
    }

    public function numerosDeCiclo(): string
    {
        return Formato::tramo(Formato::romano($this->cicloNumero), $this->cicloNumeroHasta === null ? null : Formato::romano($this->cicloNumeroHasta), $this->cubreNivel);
    }

    // A register with a grade per month and skill only fits the page with initials and a smaller type.
    public function esAncha(): bool
    {
        return count($this->columnas()) > self::COLUMNAS_A_TAMANO_NORMAL;
    }

    public function docenteCodigo(): string
    {
        return CodigoDeDocente::de($this->docenteId);
    }

    public function estaCerrada(): bool
    {
        return $this->estado === EstadoActa::Cerrada;
    }

    public function admiteRectificacion(): bool
    {
        return $this->estado === EstadoActa::Abierta;
    }
}
