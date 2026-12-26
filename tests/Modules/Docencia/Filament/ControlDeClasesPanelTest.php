<?php

declare(strict_types=1);

use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Horario;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Docencia\Actions\RegistrarLlamadoDeCierre;
use App\Modules\Docencia\Enums\EstadoDeClase;
use App\Modules\Docencia\Enums\PermisoDocencia;
use App\Modules\Docencia\Filament\Pages\ControlDeClases;
use App\Modules\Matricula\Models\Matricula;
use App\Modules\Personas\Models\Persona;
use App\Shared\Auth\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Tests\Support\PortalDocente;

beforeEach(function (): void {
    [$this->usuario, $this->docente] = PortalDocente::docente();
    Persona::query()->whereKey($this->docente->persona_id)->update(['apellido_paterno' => 'Ramos', 'apellido_materno' => 'Vega', 'nombres' => 'Julia']);
    [$this->grupo, $estudiantes] = PortalDocente::grupoConEstudiantes($this->docente, 'Quispe', 'Álvarez');
    Persona::query()->whereKey($estudiantes[0]->persona_id)->update(['apellido_materno' => 'Rojas', 'nombres' => 'Ana']);
    $this->clases = PortalDocente::clasesEnCadaEstado($this->grupo, $this->docente, $this->usuario, $estudiantes);

    // The page opens on the period in progress.
    Periodo::query()->whereKey($this->grupo->periodo_id)->update(['estado' => 'en_curso']);

    [$otroUsuario, $this->otroDocente] = PortalDocente::docente();
    [$this->otroGrupo, [$luis]] = PortalDocente::grupoConEstudiantes($this->otroDocente, 'Zapata');
    $this->otraClase = PortalDocente::dictarClase($this->otroGrupo, $this->otroDocente, $otroUsuario, [$luis->id => 'presente'], null, '2027-03-01');

    $this->travelTo(CarbonImmutable::parse('2027-03-20 12:00', 'America/Lima'));
    $this->coordinador = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, PermisoDocencia::Ver->value]);
});

it('keeps the class control away from staff without the teaching view permission', function (): void {
    $sinPermiso = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, PermisoDocencia::Reportar->value]);

    $this->actingAs($sinPermiso)->get(ControlDeClases::getUrl())->assertForbidden();
});

it('lists every class with its schedule, group, teacher, attendance at the close, state and the delegate review', function (): void {
    $this->actingAs($this->coordinador)
        ->get(ControlDeClases::getUrl())
        ->assertOk()
        ->assertSeeInOrder(['Control de clases', '17/03/2027', '15/03/2027', 'registro posterior', '10/03/2027', 'sin llamado de cierre', '08/03/2027', 'sin confirmar', '03/03/2027', 'observada', 'Quispe Rojas, Ana', 'El docente llegó a las 19:30.', '01/03/2027', '18:00 – 20:00', 'ING-01-A', 'Ramos Vega, Julia', '2 / 2', 'confirmada', 'Quispe Rojas, Ana']);
});

it('counts a late arrival as present and a class with only the closing call by its closing marks in the attendance at the close', function (): void {
    [$ana, $luis] = Matricula::query()->where('grupo_id', $this->grupo->id)->orderBy('id')->pluck('id')->all();
    $tardanza = PortalDocente::dictarClase($this->grupo, $this->docente, $this->usuario, [$ana => 'falta', $luis => 'presente'], [$ana => 'presente', $luis => 'presente'], '2027-03-22');
    $soloCierre = PortalDocente::dictarSoloCierre($this->grupo, $this->docente, $this->usuario, [$ana => 'presente', $luis => 'falta'], '2027-03-24');
    $this->travelTo(CarbonImmutable::parse('2027-03-25 12:00', 'America/Lima'));
    $this->actingAs($this->coordinador);

    Livewire::test(ControlDeClases::class)
        ->assertTableColumnStateSet('presentes', '2 / 2', $tardanza)
        ->assertTableColumnStateSet('presentes', '1 / 2', $soloCierre);
});

it('filters the classes by state, with sin confirmar computed from the time', function (EstadoDeClase $estado, string $clave): void {
    $this->actingAs($this->coordinador);

    Livewire::test(ControlDeClases::class)
        ->filterTable('estado', $estado->value)
        ->assertCanSeeTableRecords([$this->clases[$clave]])
        ->assertCanNotSeeTableRecords(collect($this->clases)->except($clave)->values()->all())
        ->assertCanNotSeeTableRecords([$this->otraClase]);
})->with([
    [EstadoDeClase::Confirmada, 'confirmada'],
    [EstadoDeClase::Observada, 'observada'],
    [EstadoDeClase::SinConfirmar, 'pendiente'],
    [EstadoDeClase::RegistroPosterior, 'posterior'],
    [EstadoDeClase::RegistroAnterior, 'anterior'],
]);

it('shows a class waiting for the delegate as por confirmar until the window closes', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-08 21:00', 'America/Lima'));
    $this->actingAs($this->coordinador);

    Livewire::test(ControlDeClases::class)
        ->filterTable('estado', EstadoDeClase::PorConfirmar->value)
        ->assertCanSeeTableRecords([$this->clases['pendiente']])
        ->assertCanNotSeeTableRecords([$this->clases['confirmada'], $this->clases['observada']]);
});

it('filters the classes by teacher, group and period', function (string $filtro, Closure $valor, bool $delOtro): void {
    $this->actingAs($this->coordinador);

    $pagina = Livewire::test(ControlDeClases::class)->filterTable('periodo', null)->filterTable($filtro, $valor->call($this));

    $delOtro
        ? $pagina->assertCanSeeTableRecords([$this->otraClase])->assertCanNotSeeTableRecords(array_values($this->clases))
        : $pagina->assertCanSeeTableRecords(array_values($this->clases))->assertCanNotSeeTableRecords([$this->otraClase]);
})->with([
    'teacher' => ['docente', fn (): int => $this->otroDocente->id, true],
    'group' => ['grupo', fn (): int => $this->otroGrupo->id, true],
    'period' => ['periodo', fn (): int => $this->grupo->periodo_id, false],
]);

it('shows the topic of each class, and a dash for a class saved before topics existed', function (): void {
    $this->actingAs($this->coordinador);

    Livewire::test(ControlDeClases::class)
        ->assertTableColumnStateSet('tema', 'Saludos y presentaciones', $this->clases['confirmada'])
        ->assertTableColumnStateSet('tema', 'Saludos y presentaciones', $this->clases['posterior'])
        ->assertTableColumnStateSet('tema', null, $this->clases['anterior']);
});

it('says which calls each class had, including one taken without the first call', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-22 20:10', 'America/Lima'));
    $soloCierre = app(RegistrarLlamadoDeCierre::class)($this->grupo->id, $this->docente->id, '2027-03-22', '18:00', array_fill_keys(Matricula::query()->where('grupo_id', $this->grupo->id)->pluck('id')->all(), 'presente'), $this->usuario, 'Saludos');
    $this->actingAs($this->coordinador);

    Livewire::test(ControlDeClases::class)
        ->assertTableColumnStateSet('llamados', 'Inicio y cierre', $this->clases['confirmada'])
        ->assertTableColumnStateSet('llamados', 'Solo inicio', $this->clases['inicio'])
        ->assertTableColumnStateSet('llamados', 'Registro posterior', $this->clases['posterior'])
        ->assertTableColumnStateSet('llamados', 'Solo cierre', $soloCierre)
        ->assertTableColumnStateSet('llamados', null, $this->clases['anterior'])
        ->assertTableColumnStateSet('estado', 'registrada', $this->clases['anterior']);
});

it('lists below the table the classes not given, newest first, and follows the table filters', function (): void {
    $this->actingAs($this->coordinador);

    Periodo::query()->whereKey($this->grupo->periodo_id)->update(['estado' => 'planificado']);
    Periodo::query()->whereKey($this->otroGrupo->periodo_id)->update(['estado' => 'en_curso']);

    Livewire::test(ControlDeClases::class)
        ->assertSeeInOrder(['Clases no dictadas', '17/03/2027', '18:00 – 20:00', 'ING-01-A', '15/03/2027', '10/03/2027', '08/03/2027', '03/03/2027'])
        ->filterTable('docente', $this->docente->id)
        ->assertDontSee('Clases no dictadas')
        ->filterTable('docente', $this->otroDocente->id)
        ->assertSee('Clases no dictadas')
        ->filterTable('docente', null)
        ->filterTable('grupo', $this->grupo->id)
        ->assertDontSee('Clases no dictadas')
        ->filterTable('grupo', null)
        ->filterTable('periodo', $this->otroGrupo->periodo_id)
        ->assertSee('Clases no dictadas');
});

it('shows no list of classes not given while every class is recorded or still inside its deadline', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-02 12:00', 'America/Lima'));
    $this->actingAs($this->coordinador);

    Livewire::test(ControlDeClases::class)->assertDontSee('Clases no dictadas');
});

it('opens on the period in progress and still shows every period when that filter is cleared', function (): void {
    $this->actingAs($this->coordinador);

    Livewire::test(ControlDeClases::class)
        ->assertCanSeeTableRecords([$this->clases['confirmada']])
        ->assertCanNotSeeTableRecords([$this->otraClase])
        ->filterTable('periodo', null)
        ->assertCanSeeTableRecords([$this->clases['confirmada'], $this->otraClase]);
});

it('shows only the latest classes not given of every year, and all of them once a filter is chosen', function (): void {
    $periodo = Periodo::factory()->create(['fecha_inicio' => '2026-01-01', 'fecha_fin' => '2026-12-31', 'matricula_inicio' => '2025-12-15', 'matricula_fin' => '2026-01-05']);
    $grupo = Grupo::factory()->create(['codigo' => 'ANUAL', 'periodo_id' => $periodo->id]);
    foreach ([1, 3, 5] as $dia) {
        Horario::factory()->for($grupo)->create(['dia_semana' => $dia, 'hora_inicio' => '08:00', 'hora_fin' => '10:00']);
    }
    PortalDocente::asignar($grupo, $this->docente);
    $this->actingAs($this->coordinador);

    Livewire::test(ControlDeClases::class)
        ->filterTable('periodo', null)
        ->assertSee('Se muestran las 100 más recientes de ')
        ->assertSee('30/12/2026')
        ->assertDontSee('02/01/2026')
        ->filterTable('periodo', $periodo->id)
        ->assertDontSee('Se muestran las')
        ->assertSee('30/12/2026')
        ->assertSee('02/01/2026');
});
