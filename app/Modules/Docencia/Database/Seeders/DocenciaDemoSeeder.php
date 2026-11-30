<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Database\Seeders;

use App\Modules\Academico\Contracts\EsquemaDelGrupo;
use App\Modules\Academico\Contracts\HorariosDeGrupos;
use App\Modules\Academico\Data\ComponenteDeEvaluacion;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Idioma;
use App\Modules\Docencia\Actions\AsignarDocente;
use App\Modules\Docencia\Actions\GuardarDisponibilidad;
use App\Modules\Docencia\Actions\RegistrarAsistencia;
use App\Modules\Docencia\Actions\RegistrarCostoPorHora;
use App\Modules\Docencia\Actions\RegistrarNotasParciales;
use App\Modules\Docencia\Data\ClaseProgramada;
use App\Modules\Docencia\Enums\EstadoAsistencia;
use App\Modules\Docencia\Models\CondicionLaboral;
use App\Modules\Docencia\Models\Docente;
use App\Modules\Docencia\Models\GradoAcademico;
use App\Modules\Docencia\Support\ClasesDelHorario;
use App\Modules\Docencia\Support\VentanasDeLlamado;
use App\Modules\Matricula\Contracts\EstudiantesDelGrupo;
use App\Modules\Matricula\Data\EstudianteDelGrupo;
use App\Modules\Personas\Models\Persona;
use App\Shared\Auth\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

// Synthetic teachers who teach the demo groups through the real Actions, with the attendance of the classes already given, partial grades and hourly costs.
// The delegates and the last classes of the demo student's English group are left to ComplementoDemoSeeder.
final class DocenciaDemoSeeder extends Seeder
{
    /**
     * Teacher, document, category, enabled languages, availability (days, from, to) and group codes of the current period.
     *
     * @var list<array{0: array{0: string, 1: string, 2: string}, 1: string, 2: array{0: string, 1: string}, 3: list<string>, 4: array{0: list<int>, 1: string, 2: string}, 5: list<string>}>
     */
    private const array DOCENTES = [
        [['Docente', 'Demo', 'Ana'], '70000002', ['contratado', 'magister'], ['ING', 'ITA'], [[1, 2, 3, 4, 5], '07:00', '13:00'], ['ING-1-M', 'ITA-1-M']],
        [['Vega', 'Ríos', 'Carlos'], '70000003', ['nombrado', 'titulado'], ['ING', 'POR', 'FRA'], [[1, 2, 3, 4, 5], '15:00', '21:00'], ['ING-5-N', 'POR-1-T', 'FRA-1-N']],
        [['Shuan', 'Ramírez', 'Julián'], '70000004', ['tercero', 'bachiller'], ['QUE'], [[6], '08:00', '19:00'], ['QUE-1-S']],
    ];

    /**
     * Teacher position in DOCENTES for each group of the closed previous periods.
     */
    private const array GRUPOS_ANTERIORES = ['ING-1-M' => 0, 'POR-1-T' => 1, 'QUE-1-S' => 2, 'ING-1-A' => 0, 'ING-2-A' => 0, 'ING-3-A' => 0, 'ING-4-A' => 0];

    public function run(): void
    {
        $administrador = User::query()->where('email', 'admin@ciln.test')->firstOrFail();

        // Fictitious hourly costs per academic degree so the hours report shows amounts.
        foreach (['certificado' => '40.00', 'bachiller' => '45.00', 'titulado' => '50.00', 'magister' => '55.00', 'doctor' => '60.00'] as $grado => $costo) {
            app(RegistrarCostoPorHora::class)(GradoAcademico::idDe($grado), $costo, CarbonImmutable::today('America/Lima')->startOfYear(), null, $administrador);
        }

        $docentes = [];

        foreach (self::DOCENTES as $posicion => [$nombre, $documento, $categoria, $idiomas, $disponibilidad, $grupos]) {
            $docentes[$posicion] = $this->docente($nombre, $documento, $categoria, $idiomas, $disponibilidad, $posicion === 0);

            foreach ($this->gruposDelPeriodo('en_curso', $grupos) as $grupo) {
                $this->dictar($grupo, $docentes[$posicion], $administrador, $grupo->codigo === ControlDeClasesDemoSeeder::GRUPO);
            }
        }

        $this->registrarNotasParciales();

        foreach ($this->gruposDelPeriodo('cerrado', array_keys(self::GRUPOS_ANTERIORES)) as $grupo) {
            $docente = $docentes[self::GRUPOS_ANTERIORES[$grupo->codigo] ?? -1] ?? null;

            if (! $docente instanceof Docente) {
                continue;
            }

            $this->dictar($grupo, $docente, $administrador);
            $this->registrarNotasDelCiclo($grupo, $docente);
        }
    }

    /**
     * @param  array{0: string, 1: string, 2: string}  $nombre
     * @param  list<string>  $idiomas
     * @param  array{0: string, 1: string}  $categoria  employment condition and academic degree codes
     * @param  array{0: list<int>, 1: string, 2: string}  $disponibilidad
     */
    private function docente(array $nombre, string $documento, array $categoria, array $idiomas, array $disponibilidad, bool $conCuenta): Docente
    {
        $usuario = $conCuenta ? User::factory()->create(['name' => 'Docente Demo', 'email' => 'docente@ciln.test', 'usuario' => $documento]) : null;
        $correo = $conCuenta ? 'docente@ciln.test' : "docente.{$documento}@ciln.test";
        $persona = Persona::factory()->create([
            'user_id' => $usuario?->id, 'numero_documento' => $documento,
            'apellido_paterno' => $nombre[0], 'apellido_materno' => $nombre[1], 'nombres' => $nombre[2], 'correo' => $correo,
        ]);
        $docente = Docente::factory()->create([
            'persona_id' => $persona->id, 'correo_institucional' => "docente.{$documento}@ciln.test", 'ruc' => "10{$documento}0",
            'condicion_laboral_id' => CondicionLaboral::idDe($categoria[0]), 'grado_academico_id' => GradoAcademico::idDe($categoria[1]),
        ]);

        foreach (Idioma::query()->whereIn('codigo', $idiomas)->pluck('id') as $idiomaId) {
            $docente->idiomas()->create(['idioma_id' => $idiomaId, 'nivel_maximo' => NivelCurricular::Avanzado]);
        }

        foreach ($disponibilidad[0] as $dia) {
            app(GuardarDisponibilidad::class)($docente->id, $dia, $disponibilidad[1], $disponibilidad[2]);
        }

        return $docente;
    }

    /**
     * @param  list<string>  $codigos
     * @return iterable<Grupo>
     */
    private function gruposDelPeriodo(string $estado, array $codigos): iterable
    {
        return Grupo::query()->whereIn('codigo', $codigos)->whereRelation('periodo', 'estado', $estado)->orderBy('id')->get();
    }

    private function dictar(Grupo $grupo, Docente $docente, User $administrador, bool $reservarClases = false): void
    {
        app(AsignarDocente::class)($grupo->id, $docente->id, $administrador);
        $this->tomarAsistencia($grupo, $docente, $this->usuarioDe($docente), $reservarClases);
    }

    // The demo teacher signs in as herself; the other synthetic teachers have no account, so the administrator records for them.
    private function usuarioDe(Docente $docente): User
    {
        return User::query()->where('email', $docente->correo_institucional === 'docente.70000002@ciln.test' ? 'docente@ciln.test' : 'admin@ciln.test')->firstOrFail();
    }

    // Every component of a finished course, in a fixed pattern with some failing students, one without the final exam and one who never showed up.
    private function registrarNotasDelCiclo(Grupo $grupo, Docente $docente): void
    {
        $componentes = collect(app(EsquemaDelGrupo::class)($grupo->id)?->ingresadas() ?? []);
        $estudiantes = app(EstudiantesDelGrupo::class)($grupo->id);
        $notas = [];

        foreach ($estudiantes as $indice => $estudiante) {
            $notas[$estudiante->matriculaId] = $componentes->mapWithKeys(fn (ComponenteDeEvaluacion $componente, int $posicion): array => [$componente->id => match (true) {
                $indice === count($estudiantes) - 1 => '',
                $indice === 2 && $componente->codigo === 'final' => '',
                $indice === 1 => '8.00',
                default => number_format(min(20, 8 + ($indice * 5 + $posicion * 3 + crc32($grupo->codigo)) % 12 + ($indice % 3) * 0.5), 2, '.', ''),
            }])->all();
        }

        app(RegistrarNotasParciales::class)($grupo->id, $docente->id, $notas, $this->usuarioDe($docente));
    }

    // Mostly present, with a few absences in a fixed pattern so every run looks the same.
    // Reserved classes stay untaken so the complement can take them with both calls at their real times.
    private function tomarAsistencia(Grupo $grupo, Docente $docente, User $usuario, bool $reservarClases): void
    {
        $horario = app(HorariosDeGrupos::class)([$grupo->id])[$grupo->id];
        $estudiantes = app(EstudiantesDelGrupo::class)($grupo->id);
        $reservadas = $reservarClases ? array_map(fn (ClaseProgramada $clase): string => $clase->clave(), ControlDeClasesDemoSeeder::reservadas($horario)) : [];

        foreach (ClasesDelHorario::hastaHoy($horario) as $numero => $clase) {
            if (in_array($clase->clave(), $reservadas, true)) {
                continue;
            }

            $presentes = ClasesDelHorario::estudiantesDe($estudiantes, $clase->fecha);
            $estados = collect($presentes)->mapWithKeys(fn (EstudianteDelGrupo $estudiante, int $indice): array => [
                $estudiante->matriculaId => match (($indice + $numero) % 9) {
                    7 => EstadoAsistencia::Falta->value,
                    default => EstadoAsistencia::Presente->value,
                },
            ])->all();

            // A registro posterior right after its closing call closed, inside the deadline the demo would otherwise miss for older classes.
            RelojDeDemo::en(
                VentanasDeLlamado::de($clase->fecha, $clase->sesion)->cierraCierre()->addMinute(),
                fn (): mixed => app(RegistrarAsistencia::class)($grupo->id, $docente->id, $clase->fecha->toDateString(), substr($clase->sesion->horaInicio, 0, 5), $estados, $usuario, TemasDeDemo::temaDeLaClase($horario, $clase->fecha)),
            );
        }
    }

    private function registrarNotasParciales(): void
    {
        $grupo = Grupo::query()->where('codigo', 'ING-1-M')->whereRelation('periodo', 'estado', 'en_curso')->firstOrFail();
        $parcial = collect(app(EsquemaDelGrupo::class)($grupo->id)?->ingresadas() ?? [])->firstWhere('codigo', 'parcial');
        $docente = Docente::query()->whereRelation('cargas', 'grupo_id', $grupo->id)->first();

        if ($parcial === null || $docente === null) {
            return;
        }

        $notas = collect(app(EstudiantesDelGrupo::class)($grupo->id))->mapWithKeys(fn (EstudianteDelGrupo $estudiante, int $indice): array => [
            $estudiante->matriculaId => [$parcial->id => number_format(10 + ($indice * 7 % 9) + ($indice % 2) * 0.5, 2, '.', '')],
        ])->all();

        app(RegistrarNotasParciales::class)($grupo->id, $docente->id, $notas, $this->usuarioDe($docente));
    }
}
