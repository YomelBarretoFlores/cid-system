<?php

declare(strict_types=1);

namespace App\Modules\Matricula\Actions;

use App\Modules\Matricula\Contracts\EstudiantesDeGrupos;
use App\Modules\Matricula\Data\EstudianteDelGrupo;
use App\Modules\Matricula\Enums\EstadoMatricula;
use App\Modules\Matricula\Models\Matricula;
use App\Modules\Personas\Contracts\FichasDePersonas;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final readonly class ListarEstudiantesDeGrupos implements EstudiantesDeGrupos
{
    public function __construct(private FichasDePersonas $fichasDePersonas) {}

    public function __invoke(array $grupoIds): array
    {
        $matriculas = Matricula::query()->whereIntegerInRaw('grupo_id', $grupoIds)->where('estado', EstadoMatricula::Activa)->get(['id', 'grupo_id', 'persona_id', 'matriculado_en']);
        $fichas = ($this->fichasDePersonas)(array_values(array_map(intval(...), $matriculas->pluck('persona_id')->unique()->all())));

        return $matriculas
            ->filter(fn (Matricula $matricula): bool => isset($fichas[$matricula->persona_id]))
            ->groupBy('grupo_id')
            ->map(fn (Collection $delGrupo): array => array_values($delGrupo
                ->map(fn (Matricula $matricula): EstudianteDelGrupo => new EstudianteDelGrupo(
                    $matricula->id,
                    $matricula->persona_id,
                    $fichas[$matricula->persona_id]->nombreCompleto,
                    $matricula->matriculado_en->timezone('America/Lima')->toDateString(),
                ))
                ->sortBy(fn (EstudianteDelGrupo $estudiante): string => Str::lower(Str::ascii($estudiante->nombreCompleto)))
                ->all()))
            ->all();
    }
}
