<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Horario;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Docencia\Actions\ConfirmarClaseDictada;
use App\Modules\Docencia\Actions\DesignarDelegado;
use App\Modules\Docencia\Actions\RegistrarAsistencia;
use App\Modules\Docencia\Actions\RegistrarLlamadoDeCierre;
use App\Modules\Docencia\Models\CargaAcademica;
use App\Modules\Docencia\Models\ClaseDictada;
use App\Modules\Docencia\Models\Docente;
use App\Modules\Matricula\Models\Matricula;
use App\Modules\Personas\Models\Persona;
use App\Shared\Auth\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

final class PortalDocente
{
    /**
     * @return array{User, Docente}
     */
    public static function docente(): array
    {
        $usuario = User::factory()->create();
        $docente = Docente::factory()->create(['persona_id' => Persona::factory()->create(['user_id' => $usuario->id])->id]);

        return [$usuario, $docente];
    }

    public static function asignar(Grupo $grupo, Docente $docente): CargaAcademica
    {
        return CargaAcademica::query()->updateOrCreate(['grupo_id' => $grupo->id], ['docente_id' => $docente->id, 'asignado_por' => User::factory()->create()->id]);
    }

    /**
     * An open group of March and April 2027 with classes on Monday and Wednesday from 18:00 to 20:00 and students with a portal account.
     *
     * @return array{Grupo, list<Matricula>}
     */
    public static function grupoConEstudiantes(Docente $docente, string ...$apellidos): array
    {
        $periodo = Periodo::factory()->create(['fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-04-25']);
        $grupo = Grupo::factory()->create(['codigo' => 'ING-01-A', 'periodo_id' => $periodo->id, 'estado' => EstadoGrupo::Abierto]);
        Horario::factory()->for($grupo)->create(['dia_semana' => 1, 'hora_inicio' => '18:00', 'hora_fin' => '20:00']);
        Horario::factory()->for($grupo)->create(['dia_semana' => 3, 'hora_inicio' => '18:00', 'hora_fin' => '20:00']);
        self::asignar($grupo, $docente);

        return [$grupo, array_values(array_map(fn (string $apellido): Matricula => Matricula::factory()->create([
            'grupo_id' => $grupo->id,
            'persona_id' => Persona::factory()->create(['user_id' => User::factory()->create()->id, 'apellido_paterno' => $apellido])->id,
            'matriculado_en' => '2027-02-20 15:00:00+00',
        ]), $apellidos))];
    }

    /**
     * Takes the first call at 18:05 and, when given, the second at 19:50 of the 18:00 class, through the teacher's Actions.
     * The second call lists every student: those left out of $cierre are marked absent, as they were at the first call.
     *
     * @param  array<int, string>  $inicio
     * @param  array<int, string>|null  $cierre
     */
    public static function dictarClase(Grupo $grupo, Docente $docente, User $usuario, array $inicio, ?array $cierre = null, string $fecha = '2027-03-10'): ClaseDictada
    {
        Carbon::setTestNow(CarbonImmutable::parse("{$fecha} 18:05", 'America/Lima'));
        $clase = app(RegistrarAsistencia::class)($grupo->id, $docente->id, $fecha, '18:00', $inicio, $usuario, 'Saludos y presentaciones');

        if ($cierre !== null) {
            $cierre += array_fill_keys(array_keys(array_diff_key($inicio, $cierre)), 'falta');
            Carbon::setTestNow(CarbonImmutable::parse("{$fecha} 19:50", 'America/Lima'));
            app(RegistrarLlamadoDeCierre::class)($grupo->id, $docente->id, $fecha, '18:00', $cierre, $usuario, 'Saludos y presentaciones');
        }

        return $clase->refresh();
    }

    /**
     * A class whose first call was missed and only the closing call was taken.
     *
     * @param  array<int, string>  $cierre
     */
    public static function dictarSoloCierre(Grupo $grupo, Docente $docente, User $usuario, array $cierre, string $fecha = '2027-03-10'): ClaseDictada
    {
        Carbon::setTestNow(CarbonImmutable::parse("{$fecha} 20:10", 'America/Lima'));

        return app(RegistrarLlamadoDeCierre::class)($grupo->id, $docente->id, $fecha, '18:00', $cierre, $usuario, 'Saludos y presentaciones')->refresh();
    }

    /**
     * One class of the group per state, through the Actions, with every student present and the first one as delegate.
     * Keys: confirmada (01/03), observada (03/03), pendiente (08/03), inicio (10/03, first call only),
     * posterior (15/03, registered on 17/03) and anterior (17/03, saved before the two calls existed).
     *
     * @param  list<Matricula>  $estudiantes
     * @return array<string, ClaseDictada>
     */
    public static function clasesEnCadaEstado(Grupo $grupo, Docente $docente, User $usuario, array $estudiantes): array
    {
        $presentes = array_fill_keys(array_map(fn (Matricula $matricula): int => $matricula->id, $estudiantes), 'presente');
        $delegado = $estudiantes[0];
        app(DesignarDelegado::class)($grupo->id, $docente->id, $delegado->id, $usuario);

        $clases = [
            'confirmada' => self::dictarClase($grupo, $docente, $usuario, $presentes, $presentes, '2027-03-01'),
            'observada' => self::dictarClase($grupo, $docente, $usuario, $presentes, $presentes, '2027-03-03'),
            'pendiente' => self::dictarClase($grupo, $docente, $usuario, $presentes, $presentes, '2027-03-08'),
            'inicio' => self::dictarClase($grupo, $docente, $usuario, $presentes, null, '2027-03-10'),
        ];

        Carbon::setTestNow(CarbonImmutable::parse('2027-03-01 20:10', 'America/Lima'));
        app(ConfirmarClaseDictada::class)($clases['confirmada']->id, $delegado->persona_id, true, null);
        Carbon::setTestNow(CarbonImmutable::parse('2027-03-03 20:10', 'America/Lima'));
        app(ConfirmarClaseDictada::class)($clases['observada']->id, $delegado->persona_id, false, 'El docente llegó a las 19:30.');

        Carbon::setTestNow(CarbonImmutable::parse('2027-03-17 10:00', 'America/Lima'));
        $clases['posterior'] = app(RegistrarAsistencia::class)($grupo->id, $docente->id, '2027-03-15', '18:00', $presentes, $usuario, 'Saludos y presentaciones');
        $clases['anterior'] = ClaseDictada::query()->create(['grupo_id' => $grupo->id, 'fecha' => '2027-03-17', 'hora_inicio' => '18:00', 'hora_fin' => '20:00', 'docente_id' => $docente->id, 'registrado_por' => $usuario->id]);

        return array_map(fn (ClaseDictada $clase): ClaseDictada => $clase->refresh(), $clases);
    }
}
