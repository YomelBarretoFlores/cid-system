<?php

declare(strict_types=1);

namespace App\Modules\Matricula\Support;

use App\Modules\Academico\Contracts\OfertaDeMatricula;
use App\Modules\Academico\Data\FichaDeGrupo;
use App\Modules\Certificacion\Contracts\EstadosDeActas;
use App\Modules\Matricula\Models\Habilitacion;
use App\Modules\Matricula\Models\Matricula;
use App\Modules\Pagos\Contracts\PagosValidadosDePersona;
use App\Modules\Pagos\Data\PagoValidado;
use App\Modules\Pagos\Enums\TipoConcepto;

// What the enrollment page offers: groups of the enabled cycles and validated payments not used yet.
final readonly class OpcionesDeMatricula
{
    public function __construct(
        private OfertaDeMatricula $ofertaDeMatricula,
        private PagosValidadosDePersona $pagosValidados,
        private EstadosDeActas $estadosDeActas,
    ) {}

    /**
     * A person not registered yet has no enabled cycle, so they are offered what anyone new is.
     *
     * @return list<FichaDeGrupo>
     */
    public function oferta(?int $personaId): array
    {
        $grupos = ($this->ofertaDeMatricula)(
            $personaId === null ? [] : Habilitacion::query()->where('persona_id', $personaId)->pluck('ciclo_id', 'idioma_id')->all(),
        );
        $conActa = ($this->estadosDeActas)(array_column($grupos, 'id'));

        return array_values(array_filter($grupos, fn (FichaDeGrupo $grupo): bool => ! isset($conActa[$grupo->id])));
    }

    /**
     * @return list<PagoValidado>
     */
    public function pagosDisponibles(int $personaId): array
    {
        $pagos = collect(($this->pagosValidados)($personaId, TipoConcepto::Matricula));
        $usados = Matricula::query()->whereIn('pago_id', $pagos->pluck('id'))->pluck('pago_id');

        return array_values($pagos->whereNotIn('id', $usados)->all());
    }
}
