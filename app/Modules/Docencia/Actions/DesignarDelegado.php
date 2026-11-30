<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Actions;

use App\Modules\Academico\Contracts\BloqueoDeGrupo;
use App\Modules\Docencia\Models\Delegado;
use App\Modules\Docencia\Support\GrupoACargo;
use App\Modules\Matricula\Contracts\EstudiantesDelGrupo;
use App\Modules\Matricula\Data\EstudianteDelGrupo;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Database\Transaccion;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;

final readonly class DesignarDelegado
{
    public function __construct(
        private BloqueoDeGrupo $bloqueoDeGrupo,
        private EstudiantesDelGrupo $estudiantesDelGrupo,
    ) {}

    public function __invoke(int $grupoId, int $docenteId, int $matriculaId, User $usuario, ?int $alternoMatriculaId = null): Delegado
    {
        return Transaccion::ejecutar(function () use ($grupoId, $docenteId, $matriculaId, $usuario, $alternoMatriculaId): Delegado {
            $grupo = ($this->bloqueoDeGrupo)($grupoId);
            GrupoACargo::asegurar($grupo, $docenteId, 'el delegado solo se designa');
            /** @var list<int> $matriculas */
            $matriculas = array_map(fn (EstudianteDelGrupo $estudiante): int => $estudiante->matriculaId, ($this->estudiantesDelGrupo)($grupoId));

            if (! in_array($matriculaId, $matriculas, true)) {
                throw new ReglaDeNegocioIncumplida("El estudiante elegido no tiene matrícula activa en el grupo {$grupo->codigo}.");
            }

            $this->asegurarAlterno($alternoMatriculaId, $matriculaId, $matriculas, $grupo->codigo);

            return Delegado::query()->updateOrCreate(['grupo_id' => $grupoId], ['matricula_id' => $matriculaId, 'alterno_matricula_id' => $alternoMatriculaId, 'designado_por' => $usuario->id]);
        });
    }

    /**
     * @param  list<int>  $matriculas
     */
    private function asegurarAlterno(?int $alternoId, int $delegadoId, array $matriculas, string $codigo): void
    {
        if ($alternoId === null) {
            return;
        }

        if ($alternoId === $delegadoId) {
            throw new ReglaDeNegocioIncumplida('El alterno debe ser distinto del delegado.');
        }

        if (! in_array($alternoId, $matriculas, true)) {
            throw new ReglaDeNegocioIncumplida("El alterno elegido no tiene matrícula activa en el grupo {$codigo}.");
        }
    }
}
