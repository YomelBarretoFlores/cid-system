<?php

declare(strict_types=1);

namespace App\Modules\Academico\Actions;

use App\Modules\Academico\Enums\RegimenDeEsquema;
use App\Modules\Academico\Models\EsquemaEvaluacion;
use App\Modules\Academico\Models\Grupo;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Illuminate\Database\Eloquent\Builder;

// A scheme no group resolves to graded nothing, so it can go; one in use is closed with an end date instead (actas keep their own copy of the columns).
final readonly class EliminarEsquemaDeEvaluacion
{
    public function __invoke(int $esquemaId): void
    {
        Transaccion::ejecutar(function () use ($esquemaId): void {
            $esquema = EsquemaEvaluacion::query()->whereKey($esquemaId)->lockForUpdate()->first()
                ?? throw new ReglaDeNegocioIncumplida('Ese sistema de evaluación ya no existe; actualiza la página.');

            if (self::enUso($esquema)) {
                throw new ReglaDeNegocioIncumplida('Este sistema ya se aplica a grupos; para dejar de usarlo, ponle una fecha de fin.');
            }

            $esquema->delete();
        });
    }

    public static function enUso(EsquemaEvaluacion $esquema): bool
    {
        return Grupo::query()
            ->with(['ciclo', 'periodo'])
            ->whereHas('periodo', fn (Builder $periodo): Builder => $periodo->where('fecha_inicio', '>=', $esquema->vigente_desde->toDateString())
                ->when($esquema->vigente_hasta !== null, fn (Builder $hasta): Builder => $hasta->where('fecha_inicio', '<=', $esquema->vigente_hasta?->toDateString())))
            ->when($esquema->idioma_id !== null, fn (Builder $grupos): Builder => $grupos->whereHas('ciclo', fn (Builder $ciclo): Builder => $ciclo->where('idioma_id', $esquema->idioma_id)))
            ->when($esquema->nivel !== null, fn (Builder $grupos): Builder => $grupos->whereHas('ciclo', fn (Builder $ciclo): Builder => $ciclo->where('nivel', $esquema->nivel)))
            ->when($esquema->programa_id !== null, fn (Builder $grupos): Builder => $grupos->where('programa_id', $esquema->programa_id))
            ->when($esquema->regimen instanceof RegimenDeEsquema, fn (Builder $grupos): Builder => $grupos->where(['es_acelerado' => $esquema->regimen !== RegimenDeEsquema::Regular, 'cubre_nivel' => $esquema->regimen === RegimenDeEsquema::Nivel]))
            ->get()
            ->contains(fn (Grupo $grupo): bool => self::aplicadoA($grupo) === $esquema->id);
    }

    private static function aplicadoA(Grupo $grupo): ?int
    {
        $id = EsquemaEvaluacion::query()
            ->aplicables($grupo->periodo->fecha_inicio->toDateString(), $grupo->ciclo->idioma_id, $grupo->ciclo->nivel, $grupo->programa_id, RegimenDeEsquema::delGrupo($grupo))
            ->value('id');

        return is_int($id) ? $id : null;
    }
}
