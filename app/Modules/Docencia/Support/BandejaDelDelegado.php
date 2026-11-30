<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Support;

use App\Modules\Academico\Contracts\DetalleDeGrupos;
use App\Modules\Docencia\Data\ClaseParaConfirmar;
use App\Modules\Docencia\Data\ClasesDelDelegado;
use App\Modules\Docencia\Enums\ConfirmacionDeClase;
use App\Modules\Docencia\Enums\EstadoDeClase;
use App\Modules\Docencia\Models\Asistencia;
use App\Modules\Docencia\Models\ClaseDictada;
use App\Modules\Docencia\Models\Delegado;
use App\Modules\Docencia\Models\Docente;
use App\Modules\Matricula\Contracts\MatriculasActivasDePersona;
use App\Modules\Matricula\Data\EstudianteDelGrupo;
use App\Modules\Personas\Contracts\FichasDePersonas;
use App\Shared\Parametros\Contracts\ParametrosDelSistema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

// What the portal reads for a delegate or alternate: the classes of the groups where the person currently holds the role.
final readonly class BandejaDelDelegado
{
    private const int REVISADAS = 10;

    public function __construct(
        private MatriculasActivasDePersona $matriculasActivasDePersona,
        private DelegadoDelGrupo $delegadoDelGrupo,
        private DetalleDeGrupos $detalleDeGrupos,
        private FichasDePersonas $fichasDePersonas,
        private ParametrosDelSistema $parametrosDelSistema,
    ) {}

    public function __invoke(int $personaId): ClasesDelDelegado
    {
        $roles = $this->roles($personaId);

        if ($roles === []) {
            return new ClasesDelDelegado(false, [], []);
        }

        $revisadas = $this->revisadas(array_keys($roles));
        $porConfirmar = $this->porConfirmar(array_keys($roles));
        $asistencias = Asistencia::query()->whereIn('clase_id', $porConfirmar->concat($revisadas)->modelKeys())->get()->groupBy('clase_id');
        $porConfirmar = $porConfirmar->filter(fn (ClaseDictada $clase): bool => ! $roles[$clase->grupo_id]->esAlterno() || ! $roles[$clase->grupo_id]->delegadoPresente(RolDeConfirmacion::presentes($asistencias[$clase->id] ?? [])));
        $fichas = $this->fichas($porConfirmar->concat($revisadas), $roles, $asistencias);

        return new ClasesDelDelegado(true, array_values($porConfirmar->map($fichas)->all()), array_values($revisadas->map($fichas)->all()));
    }

    /**
     * A person enrolled in a group is its delegate or alternate only while that enrollment holds the role.
     *
     * @return array<int, RolDeConfirmacion> group id => the person's role
     */
    private function roles(int $personaId): array
    {
        $matriculas = array_keys(($this->matriculasActivasDePersona)($personaId));

        if ($matriculas === []) {
            return [];
        }

        $roles = [];
        $filas = Delegado::query()->whereIn('matricula_id', $matriculas)->orWhereIn('alterno_matricula_id', $matriculas)->pluck('grupo_id');

        foreach ($filas as $grupoId) {
            $delegado = ($this->delegadoDelGrupo)((int) $grupoId);
            $alterno = $this->delegadoDelGrupo->alterno((int) $grupoId);
            $propio = collect([$delegado, $alterno])->first(fn (?EstudianteDelGrupo $estudiante): bool => $estudiante?->personaId === $personaId);

            if ($propio !== null) {
                $roles[(int) $grupoId] = new RolDeConfirmacion($propio->matriculaId, $delegado?->matriculaId, $alterno?->matriculaId);
            }
        }

        return $roles;
    }

    /**
     * @param  list<int>  $grupoIds
     * @return Collection<int, ClaseDictada>
     */
    private function porConfirmar(array $grupoIds): Collection
    {
        $ahora = ClasesDelHorario::ahora();
        $desde = $ahora->subMinutes(($this->parametrosDelSistema)()->confirmacionMinutosDespuesDelFin)->subDay();

        return ClaseDictada::query()
            ->whereIn('grupo_id', $grupoIds)
            ->where('confirmacion', ConfirmacionDeClase::Pendiente)
            ->where('fecha', '>=', $desde->toDateString())
            ->orderByDesc('fecha')->orderByDesc('hora_inicio')
            ->get()
            ->filter(fn (ClaseDictada $clase): bool => EstadoDeLaClase::de($clase, $ahora) === EstadoDeClase::PorConfirmar)
            ->values();
    }

    /**
     * @param  list<int>  $grupoIds
     * @return Collection<int, ClaseDictada>
     */
    private function revisadas(array $grupoIds): Collection
    {
        return ClaseDictada::query()
            ->whereIn('grupo_id', $grupoIds)
            ->whereIn('confirmacion', [ConfirmacionDeClase::Confirmada, ConfirmacionDeClase::Observada])
            ->orderByDesc('confirmada_en')
            ->limit(self::REVISADAS)
            ->get();
    }

    /**
     * @param  Collection<int, ClaseDictada>  $clases
     * @param  array<int, RolDeConfirmacion>  $roles
     * @param  SupportCollection<int, Collection<int, Asistencia>>  $asistencias  by class id
     * @return \Closure(ClaseDictada): ClaseParaConfirmar
     */
    private function fichas(Collection $clases, array $roles, SupportCollection $asistencias): \Closure
    {
        $grupos = ($this->detalleDeGrupos)(array_keys($roles));
        $docentes = $this->nombresDeDocentes($clases);

        return function (ClaseDictada $clase) use ($asistencias, $grupos, $docentes, $roles): ClaseParaConfirmar {
            $presentes = RolDeConfirmacion::presentes($asistencias[$clase->id] ?? []);
            $rol = $roles[$clase->grupo_id];
            $grupo = $grupos[$clase->grupo_id] ?? null;

            return new ClaseParaConfirmar(
                claseId: $clase->id,
                fecha: $clase->fecha,
                horario: substr($clase->hora_inicio, 0, 5).' – '.substr($clase->hora_fin, 0, 5),
                grupo: $grupo === null ? '—' : "{$grupo->codigo} · {$grupo->idioma} ciclo {$grupo->cicloNumero}",
                docente: $docentes[$clase->docente_id] ?? '—',
                presentes: count($presentes),
                estudiantes: ($asistencias[$clase->id] ?? new Collection)->count(),
                vence: VentanasDeLlamado::deLaClase($clase)->venceConfirmacion(),
                puedeConfirmar: $rol->puedeConfirmar($presentes),
                comoAlterno: $rol->esAlterno(),
                confirmacion: $clase->confirmacion ?? ConfirmacionDeClase::Pendiente,
                observacion: $clase->observacion,
                tema: $clase->tema,
            );
        };
    }

    /**
     * @param  Collection<int, ClaseDictada>  $clases
     * @return array<int, string> teacher id => full name
     */
    private function nombresDeDocentes(Collection $clases): array
    {
        $personas = Docente::query()->whereKey($clases->pluck('docente_id')->unique()->all())->pluck('persona_id', 'id');
        $fichas = ($this->fichasDePersonas)(array_values(array_map(intval(...), $personas->unique()->all())));

        return $personas->map(fn (int $personaId): string => $fichas[$personaId]->nombreCompleto ?? '—')->all();
    }
}
