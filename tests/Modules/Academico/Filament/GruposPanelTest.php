<?php

declare(strict_types=1);

use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Academico\Enums\PermisoAcademico;
use App\Modules\Academico\Filament\Resources\Grupos\GrupoResource;
use App\Modules\Academico\Filament\Resources\Grupos\Pages\CreateGrupo;
use App\Modules\Academico\Filament\Resources\Grupos\Pages\EditGrupo;
use App\Modules\Academico\Filament\Resources\Grupos\Pages\ListGrupos;
use App\Modules\Academico\Filament\Resources\Grupos\Pages\ViewGrupo;
use App\Modules\Academico\Filament\Resources\Grupos\RelationManagers\HorariosRelationManager;
use App\Modules\Academico\Models\Aula;
use App\Modules\Academico\Models\Ciclo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Horario;
use App\Modules\Academico\Models\Idioma;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Academico\Models\Programa;
use App\Modules\Docencia\Contracts\AsignacionDeDocente;
use App\Modules\Docencia\Contracts\DocenteDelGrupo;
use App\Modules\Docencia\Enums\EstadoDocente;
use App\Modules\Docencia\Enums\PermisoDocencia;
use App\Modules\Docencia\Models\Docente;
use App\Modules\Personas\Models\Persona;
use App\Shared\Auth\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\OfertaAcademica;

beforeEach(function (): void {
    $this->gestor = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, ...PermisoAcademico::valores()]);
    $this->periodo = Periodo::factory()->create(['nombre' => 'Marzo 2027']);
    $this->idioma = Idioma::factory()->create(['nombre' => 'Inglés']);
    $this->ciclo = Ciclo::factory()->for($this->idioma)->create(['numero' => 3, 'nivel' => NivelCurricular::Basico]);
    $this->cicloSiguiente = Ciclo::factory()->for($this->idioma)->create(['numero' => 4, 'nivel' => NivelCurricular::Basico, 'nombre' => 'Básico IV']);
    $this->aula = Aula::factory()->create(['codigo' => 'A-101', 'capacidad' => 30]);
    $this->grupo = Grupo::factory()->create([
        'periodo_id' => $this->periodo->id, 'ciclo_id' => $this->ciclo->id, 'aula_id' => $this->aula->id,
        'codigo' => 'ING-03-A', 'cupo_maximo' => 25, 'estado' => EstadoGrupo::Abierto,
    ]);
    DB::table('aca_grupos')->where('id', $this->grupo->id)->update(['matriculados' => 5]);
});

function horariosDe(Grupo $grupo): Testable
{
    return Livewire::test(HorariosRelationManager::class, ['ownerRecord' => $grupo, 'pageClass' => EditGrupo::class]);
}

function formularioDeGrupo(array $cambios = []): array
{
    return [
        'periodo_id' => test()->periodo->id,
        'ciclo_id' => test()->ciclo->id,
        'codigo' => 'ING-03-B',
        'modalidad' => 'presencial',
        'es_acelerado' => false,
        'aula_id' => test()->aula->id,
        'cupo_maximo' => 20,
        'cupo_minimo' => 8,
        'programa_id' => Programa::query()->where('codigo', 'JA')->value('id'),
        ...$cambios,
    ];
}

it('keeps the groups away from users without the academic read permission', function (): void {
    $ajeno = User::factory()->create()->givePermissionTo(User::ADMIN_PANEL_PERMISSION);

    $this->actingAs($ajeno)->get(GrupoResource::getUrl('index'))->assertForbidden();
    $this->actingAs($ajeno)->get(GrupoResource::getUrl('edit', ['record' => $this->grupo]))->assertForbidden();
});

it('lists groups with their offer, classroom, quota and vacancies', function (): void {
    $virtual = Grupo::factory()->create([
        'periodo_id' => $this->periodo->id, 'ciclo_id' => $this->ciclo->id, 'modalidad' => 'virtual',
        'enlace_virtual' => 'https://meet.example.test/v', 'estado' => EstadoGrupo::Programado,
    ]);
    $this->actingAs($this->gestor);

    Livewire::test(ListGrupos::class)
        ->assertCanSeeTableRecords([$this->grupo, $virtual])
        ->assertSeeHtml('data-idioma="Inglés"')
        ->assertSeeText('Inglés · Ciclo 3 (Básico)')
        ->assertTableColumnFormattedStateSet('modalidad', 'Presencial', $this->grupo)
        ->assertTableColumnStateSet('aula.codigo', 'A-101', $this->grupo)
        ->assertTableColumnStateSet('matriculados', 5, $this->grupo)
        ->assertTableColumnStateSet('vacantes_disponibles', 20, $this->grupo)
        ->assertTableColumnFormattedStateSet('estado', 'Abierto', $this->grupo)
        ->assertTableColumnFormattedStateSet('estado', 'Programado', $virtual);
});

it('filters groups by period, state, modality and language', function (): void {
    $otroIdioma = Ciclo::factory()->create();
    $otro = Grupo::factory()->create([
        'ciclo_id' => $otroIdioma->id, 'modalidad' => 'virtual',
        'enlace_virtual' => 'https://meet.example.test/o', 'estado' => EstadoGrupo::Programado,
    ]);
    $this->actingAs($this->gestor);

    Livewire::test(ListGrupos::class)
        ->filterTable('periodo', $this->periodo->id)->assertCanSeeTableRecords([$this->grupo])->assertCanNotSeeTableRecords([$otro])
        ->resetTableFilters()
        ->filterTable('estado', EstadoGrupo::Programado->value)->assertCanSeeTableRecords([$otro])->assertCanNotSeeTableRecords([$this->grupo])
        ->resetTableFilters()
        ->filterTable('modalidad', 'presencial')->assertCanSeeTableRecords([$this->grupo])->assertCanNotSeeTableRecords([$otro])
        ->resetTableFilters()
        ->filterTable('idioma', $this->idioma->id)->assertCanSeeTableRecords([$this->grupo])->assertCanNotSeeTableRecords([$otro]);
});

it('creates a group through the action as scheduled', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo(['es_acelerado' => true]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Grupo::query()->where('codigo', 'ING-03-B')->sole())
        ->aula_id->toBe($this->aula->id)
        ->es_acelerado->toBeTrue()
        ->ciclo_hasta_id->toBe($this->cicloSiguiente->id)
        ->estado->toBe(EstadoGrupo::Programado)
        ->matriculados->toBe(0);
});

it('shows the second cycle of an accelerated group in the form and in the list', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo(['es_acelerado' => true]))
        ->assertSeeText('Cubre también: Básico IV')
        ->call('create');

    Livewire::test(ListGrupos::class)
        ->assertSeeText('Inglés · Ciclos 3 y 4 (Básico)')
        ->assertSeeText('Inglés · Ciclo 3 (Básico)');
});

it('turns on the accelerated regime when Posgrado is chosen and creates its group for the whole level', function (): void {
    $posgrado = Programa::query()->where('codigo', 'POSGRADO')->sole();
    $trimestre = Periodo::factory()->create(['nombre' => 'Posgrado: marzo a mayo', 'tipo' => 'nivel']);
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo())
        ->assertFormFieldExists('periodo_id', fn (Select $campo): bool => $campo->getOptions() === [$this->periodo->id => 'Marzo 2027'])
        ->set('data.programa_id', $posgrado->id)
        ->assertSchemaStateSet(['es_acelerado' => true, 'periodo_id' => null])
        ->assertFormFieldExists('periodo_id', fn (Select $campo): bool => $campo->getOptions() === [$trimestre->id => 'Posgrado: marzo a mayo'])
        ->set('data.periodo_id', $trimestre->id)
        ->assertSee('Cubre el nivel completo:')
        ->call('create')
        ->assertHasNoFormErrors();

    $grupo = Grupo::query()->where('codigo', 'ING-03-B')->sole();
    expect($grupo)->programa_id->toBe($posgrado->id)->cubre_nivel->toBeTrue()->ciclo_hasta_id->toBe($this->cicloSiguiente->id);

    Livewire::test(ListGrupos::class)->assertTableColumnStateSet('programa.nombre', 'Posgrado', $grupo)->assertTableColumnStateSet('es_acelerado', 'Nivel completo', $grupo);
});

it('says a Posgrado group covers the whole level before its cycle is chosen', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)
        ->set('data.programa_id', Programa::query()->where('codigo', 'POSGRADO')->value('id'))
        ->assertSee('Cubre todos los ciclos del nivel.');
});

it('leaves the closed periods out of a new group', function (): void {
    $this->periodo->update(['estado' => EstadoPeriodo::Cerrado]);
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)->assertFormFieldExists('periodo_id', fn (Select $campo): bool => $campo->getOptions() === []);
});

it('refuses a regular group in Posgrado', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo())
        ->set('data.programa_id', Programa::query()->where('codigo', 'POSGRADO')->value('id'))
        ->set('data.periodo_id', Periodo::factory()->create(['tipo' => 'nivel'])->id)
        ->set('data.es_acelerado', false)
        ->call('create')
        ->assertNotified('El programa Posgrado solo admite grupos acelerados.');
});

it('shows a broken group rule as a notification and keeps the form', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo(['cupo_maximo' => 35]))
        ->call('create')
        ->assertNotified('El aula A-101 tiene capacidad para 30 estudiantes; el cupo máximo no puede superarla.');

    expect(Grupo::query()->where('codigo', 'ING-03-B')->exists())->toBeFalse();
});

it('creates a virtual group with its link and no classroom', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo(['modalidad' => 'virtual', 'aula_id' => null, 'enlace_virtual' => 'https://meet.example.test/b', 'cupo_maximo' => 40]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Grupo::query()->where('codigo', 'ING-03-B')->sole())
        ->aula_id->toBeNull()
        ->enlace_virtual->toBe('https://meet.example.test/b');
});

it('creates a virtual group leaving the link empty', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo(['modalidad' => 'virtual', 'aula_id' => null, 'enlace_virtual' => null]))
        ->assertSee('Opcional. Déjalo vacío si el docente comparte un enlace distinto en cada clase.')
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Grupo::query()->where('codigo', 'ING-03-B')->sole())->aula_id->toBeNull()->enlace_virtual->toBeNull();
});

it('edits a group through the action and refuses a quota below the enrolled students', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(EditGrupo::class, ['record' => $this->grupo->getRouteKey()])
        ->assertActionDoesNotExist('delete')
        ->assertSeeText('No puede ser menor que los 5 estudiantes matriculados.')
        ->fillForm(['cupo_maximo' => 4, 'cupo_minimo' => 2])
        ->call('save')
        ->assertHasFormErrors(['cupo_maximo']);
    expect($this->grupo->refresh()->cupo_maximo)->toBe(25);

    Livewire::test(EditGrupo::class, ['record' => $this->grupo->getRouteKey()])
        ->fillForm(['codigo' => 'ING-03-Z', 'cupo_maximo' => 28])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($this->grupo->refresh())
        ->codigo->toBe('ING-03-Z')
        ->cupo_maximo->toBe(28)
        ->matriculados->toBe(5);
});

it('adds, edits and removes schedule lines with weekday names', function (): void {
    OfertaAcademica::matricular($this->grupo, 0);
    $this->actingAs($this->gestor);

    horariosDe($this->grupo)
        ->callAction(TestAction::make('agregarHorario')->table(), data: ['dia_semana' => 2, 'hora_inicio' => '18:00', 'hora_fin' => '20:00'])
        ->assertHasNoFormErrors()
        ->assertNotified('Horario agregado');
    $horario = $this->grupo->horarios()->sole();
    expect($horario)->dia_semana->toBe(2)->hora_inicio->toBe('18:00:00');

    horariosDe($this->grupo)
        ->assertTableColumnFormattedStateSet('dia_semana', 'Martes', $horario)
        ->assertTableColumnFormattedStateSet('hora_inicio', '18:00', $horario)
        ->callAction(TestAction::make('editarHorario')->table($horario), data: ['dia_semana' => 4, 'hora_inicio' => '17:00', 'hora_fin' => '19:00'])
        ->assertNotified('Horario actualizado');
    expect($horario->refresh())->dia_semana->toBe(4)->hora_fin->toBe('19:00:00');

    horariosDe($this->grupo)->callAction(TestAction::make('delete')->table($horario));
    expect(Horario::query()->whereKey($horario->id)->exists())->toBeFalse();
});

it('explains a classroom clash when adding a schedule line', function (): void {
    $ocupante = Grupo::factory()->create(['periodo_id' => $this->periodo->id, 'aula_id' => $this->aula->id, 'codigo' => 'FRA-01']);
    Horario::factory()->for($ocupante)->create(['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '10:00']);
    OfertaAcademica::matricular($this->grupo, 0);
    $this->actingAs($this->gestor);

    horariosDe($this->grupo)
        ->callAction(TestAction::make('agregarHorario')->table(), data: ['dia_semana' => 1, 'hora_inicio' => '09:00', 'hora_fin' => '11:00'])
        ->assertNotified('El aula A-101 ya está ocupada por el grupo FRA-01 el Lunes de 08:00 a 10:00.');

    expect($this->grupo->horarios()->count())->toBe(0);
});

it('offers each state change only where the transition is allowed', function (): void {
    $programado = Grupo::factory()->create(['periodo_id' => $this->periodo->id, 'estado' => EstadoGrupo::Programado]);
    $cerrado = Grupo::factory()->create(['periodo_id' => $this->periodo->id, 'estado' => EstadoGrupo::Cerrado]);
    $finalizado = Grupo::factory()->create(['periodo_id' => $this->periodo->id, 'estado' => EstadoGrupo::Finalizado]);
    $this->actingAs($this->gestor);

    Livewire::test(ListGrupos::class)
        ->assertActionVisible(TestAction::make('abrir')->table($programado))
        ->assertActionHidden(TestAction::make('cerrar')->table($programado))
        ->assertActionVisible(TestAction::make('cancelar')->table($programado))
        ->assertActionHidden(TestAction::make('abrir')->table($this->grupo))
        ->assertActionVisible(TestAction::make('cerrar')->table($this->grupo))
        ->assertActionHidden(TestAction::make('finalizar')->table($this->grupo))
        ->assertActionVisible(TestAction::make('abrir')->table($cerrado))
        ->assertActionVisible(TestAction::make('finalizar')->table($cerrado))
        ->assertActionHidden(TestAction::make('abrir')->table($finalizado))
        ->assertActionHidden(TestAction::make('cancelar')->table($finalizado));
});

it('hides open and reopen while the period of the group no longer takes enrollments', function (): void {
    $this->periodo->update(['estado' => EstadoPeriodo::EnCurso]);
    $this->travelTo($this->periodo->matricula_fin->addDays(2));
    $programado = Grupo::factory()->create(['periodo_id' => $this->periodo->id, 'estado' => EstadoGrupo::Programado]);
    $cerrado = Grupo::factory()->create(['periodo_id' => $this->periodo->id, 'estado' => EstadoGrupo::Cerrado]);
    $this->actingAs($this->gestor);

    Livewire::test(ListGrupos::class)
        ->assertActionHidden(TestAction::make('abrir')->table($programado))
        ->assertActionHidden(TestAction::make('abrir')->table($cerrado))
        ->assertActionVisible(TestAction::make('finalizar')->table($cerrado));
});

it('changes the state from the group page and explains a refused cancellation', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(EditGrupo::class, ['record' => $this->grupo->getRouteKey()])
        ->callAction('cancelar')
        ->assertNotified('No se puede cancelar un grupo con 5 estudiantes matriculados.');
    expect($this->grupo->refresh()->estado)->toBe(EstadoGrupo::Abierto);

    Livewire::test(EditGrupo::class, ['record' => $this->grupo->getRouteKey()])
        ->callAction('cerrar')
        ->assertNotified('Grupo cerrado');
    expect($this->grupo->refresh()->estado)->toBe(EstadoGrupo::Cerrado);
});

it('lets read-only users view a group and its schedule but hides every change', function (): void {
    $lector = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, PermisoAcademico::Ver->value]);
    Horario::factory()->for($this->grupo)->create(['dia_semana' => 6, 'hora_inicio' => '09:00', 'hora_fin' => '12:00']);
    $this->actingAs($lector);

    $this->get(GrupoResource::getUrl('view', ['record' => $this->grupo]))->assertOk()->assertSee('ING-03-A');
    $this->get(GrupoResource::getUrl('edit', ['record' => $this->grupo]))->assertForbidden();

    Livewire::test(ListGrupos::class)
        ->assertCanSeeTableRecords([$this->grupo])
        ->assertActionHidden(TestAction::make('cerrar')->table($this->grupo))
        ->assertActionHidden(TestAction::make('cancelar')->table($this->grupo))
        ->assertActionHidden('create');

    horariosDe($this->grupo)->assertActionHidden(TestAction::make('agregarHorario')->table());
});

it('does not offer cycles of an inactive language for new groups', function (): void {
    $this->idioma->update(['activo' => false]);
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo())
        ->call('create')
        ->assertHasFormErrors(['ciclo_id']);

    expect(Grupo::query()->where('codigo', 'ING-03-B')->exists())->toBeFalse();
});

it('edits a group whose classroom was deactivated, keeping that classroom', function (): void {
    $this->aula->update(['activo' => false]);
    $this->actingAs($this->gestor);

    Livewire::test(EditGrupo::class, ['record' => $this->grupo->getRouteKey()])
        ->fillForm(['cupo_maximo' => 20])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->grupo->refresh())
        ->cupo_maximo->toBe(20)
        ->aula_id->toBe($this->aula->id);
});

it('hides schedule changes on a finished group', function (): void {
    $horario = Horario::factory()->for($this->grupo)->create(['dia_semana' => 2, 'hora_inicio' => '08:00', 'hora_fin' => '10:00']);
    DB::table('aca_grupos')->where('id', $this->grupo->id)->update(['estado' => EstadoGrupo::Finalizado->value]);
    $this->actingAs($this->gestor);

    horariosDe($this->grupo->refresh())
        ->assertActionHidden(TestAction::make('agregarHorario')->table())
        ->assertActionHidden(TestAction::make('editarHorario')->table($horario))
        ->assertActionHidden(TestAction::make('delete')->table($horario));
});

it('explains why the schedule of a group with enrolled students cannot change', function (): void {
    $horario = Horario::factory()->for($this->grupo)->create(['dia_semana' => 2, 'hora_inicio' => '08:00', 'hora_fin' => '10:00']);
    $this->actingAs($this->gestor);
    $mensaje = 'El horario del grupo ING-03-A no puede cambiar porque ya tiene estudiantes matriculados o clases dictadas.';

    horariosDe($this->grupo)
        ->callAction(TestAction::make('agregarHorario')->table(), data: ['dia_semana' => 4, 'hora_inicio' => '18:00', 'hora_fin' => '20:00'])
        ->assertNotified($mensaje);
    horariosDe($this->grupo)
        ->callAction(TestAction::make('delete')->table($horario))
        ->assertNotified($mensaje);

    expect($this->grupo->horarios()->get()->modelKeys())->toBe([$horario->id]);
});

it('lists what a group is missing when it cannot be opened', function (): void {
    $programado = Grupo::factory()->create(['periodo_id' => $this->periodo->id, 'codigo' => 'ING-03-P', 'estado' => EstadoGrupo::Programado]);
    $this->actingAs($this->gestor);

    Livewire::test(EditGrupo::class, ['record' => $programado->getRouteKey()])
        ->callAction('abrir')
        ->assertNotified('No se puede abrir el grupo ING-03-P: no tiene horario; no tiene docente asignado.');

    expect($programado->refresh()->estado)->toBe(EstadoGrupo::Programado);
});

it('shows the enrolled students and the minimum quota before closing a group below it', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(EditGrupo::class, ['record' => $this->grupo->getRouteKey()])
        ->mountAction('cerrar')
        ->assertMountedActionModalSee('El grupo tiene 5 matriculados y el mínimo de apertura es 10. ¿Iniciar de todas formas?');
});

it('offers no edit for a cancelled or finished group and forbids its edit page', function (EstadoGrupo $estado): void {
    $abierto = Grupo::factory()->create(['periodo_id' => $this->periodo->id, 'ciclo_id' => $this->ciclo->id, 'codigo' => 'ING-03-Z', 'estado' => EstadoGrupo::Abierto]);
    DB::table('aca_grupos')->where('id', $this->grupo->id)->update(['estado' => $estado->value]);
    $this->actingAs($this->gestor);

    Livewire::test(ListGrupos::class)
        ->assertActionHidden(TestAction::make('edit')->table($this->grupo))
        ->assertActionVisible(TestAction::make('edit')->table($abierto));
    Livewire::test(ViewGrupo::class, ['record' => $this->grupo->getRouteKey()])->assertActionHidden('edit');
    Livewire::test(ViewGrupo::class, ['record' => $abierto->getRouteKey()])->assertActionVisible('edit');
    $this->get(GrupoResource::getUrl('edit', ['record' => $this->grupo]))->assertForbidden();
    $this->get(GrupoResource::getUrl('edit', ['record' => $abierto]))->assertOk();
})->with([EstadoGrupo::Cancelado, EstadoGrupo::Finalizado]);

function docenteDisponible(Idioma $idioma, NivelCurricular $nivel, array $persona = []): Docente
{
    $docente = Docente::factory()->create(['persona_id' => Persona::factory()->create($persona)->id]);
    $docente->idiomas()->create(['idioma_id' => $idioma->id, 'nivel_maximo' => $nivel]);
    $docente->disponibilidades()->create(['dia_semana' => 1, 'hora_inicio' => '07:00', 'hora_fin' => '13:00']);

    return $docente;
}

it('creates a group with its schedule and its teacher in one screen and opens the group page', function (): void {
    $docente = docenteDisponible($this->idioma, NivelCurricular::Intermedio, ['apellido_paterno' => 'Rímac', 'nombres' => 'Rosa']);
    $this->actingAs($this->gestor->givePermissionTo(PermisoDocencia::Gestionar->value));
    $deshacer = Repeater::fake();

    $pagina = Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo([
            'horarios' => [['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '10:00']],
            'docente_id' => $docente->id,
        ]))
        ->call('create')
        ->assertHasNoFormErrors();
    $deshacer();

    $grupo = Grupo::query()->where('codigo', 'ING-03-B')->sole();
    $pagina->assertRedirect(GrupoResource::getUrl('view', ['record' => $grupo]));

    expect($grupo->horarios()->get(['dia_semana', 'hora_inicio', 'hora_fin'])->map->only(['dia_semana', 'hora_inicio', 'hora_fin'])->all())
        ->toBe([['dia_semana' => 1, 'hora_inicio' => '08:00:00', 'hora_fin' => '10:00:00']])
        ->and(app(DocenteDelGrupo::class)($grupo->id)?->docenteId)->toBe($docente->id);
});

it('offers only the active teachers enabled for the language up to the level of the cycle', function (): void {
    $habilitado = docenteDisponible($this->idioma, NivelCurricular::Basico, ['apellido_paterno' => 'Rímac', 'nombres' => 'Rosa']);
    $otroIdioma = docenteDisponible(Idioma::factory()->create(), NivelCurricular::Avanzado);
    $inactivo = docenteDisponible($this->idioma, NivelCurricular::Avanzado);
    $inactivo->update(['estado' => EstadoDocente::Inactivo]);
    $this->actingAs($this->gestor->givePermissionTo(PermisoDocencia::Gestionar->value));

    Livewire::test(CreateGrupo::class)
        ->fillForm(['ciclo_id' => $this->ciclo->id])
        ->assertFormFieldExists('docente_id', fn (Select $campo): bool => array_keys($campo->getOptions()) === [$habilitado->id]);
});

it('saves neither the group nor its schedule when the teacher cannot take it', function (): void {
    $docente = docenteDisponible($this->idioma, NivelCurricular::Basico);
    $this->actingAs($this->gestor->givePermissionTo(PermisoDocencia::Gestionar->value));
    $deshacer = Repeater::fake();

    Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo([
            'horarios' => [['dia_semana' => 2, 'hora_inicio' => '18:00', 'hora_fin' => '20:00']],
            'docente_id' => $docente->id,
        ]))
        ->call('create')
        ->assertNotified('La sesión del Martes de 18:00 a 20:00 del grupo ING-03-B está fuera de la disponibilidad del docente.');
    $deshacer();

    expect(Grupo::query()->where('codigo', 'ING-03-B')->exists())->toBeFalse();
});

it('shows the teacher on the group page and assigns or changes it there', function (): void {
    $docente = docenteDisponible($this->idioma, NivelCurricular::Basico, ['apellido_paterno' => 'Rímac', 'apellido_materno' => 'Huaylas', 'nombres' => 'Rosa']);
    $this->grupo->horarios()->create(['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '10:00']);
    $this->actingAs($this->gestor->givePermissionTo(PermisoDocencia::Gestionar->value));

    Livewire::test(ViewGrupo::class, ['record' => $this->grupo->getRouteKey()])
        ->assertSchemaStateSet(['docente_actual' => 'Por asignar'])
        ->assertActionHasLabel('asignarDocente', 'Asignar docente')
        ->callAction('asignarDocente', data: ['docente_id' => $docente->id])
        ->assertNotified('Docente asignado')
        ->assertSchemaStateSet(['docente_actual' => 'Rímac Huaylas, Rosa'])
        ->assertActionHasLabel('asignarDocente', 'Cambiar docente');

    expect(app(DocenteDelGrupo::class)($this->grupo->id)?->docenteId)->toBe($docente->id);
});

it('hides the teacher choice from staff who cannot manage teaching', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)->assertFormFieldDoesNotExist('docente_id');
    Livewire::test(ViewGrupo::class, ['record' => $this->grupo->getRouteKey()])->assertActionHidden('asignarDocente');
});

it('refuses to assign a teacher through the contract to staff who cannot manage teaching', function (): void {
    $docente = docenteDisponible($this->idioma, NivelCurricular::Basico);

    expect(fn () => app(AsignacionDeDocente::class)($this->grupo->id, $docente->id, $this->gestor))->toThrow(AuthorizationException::class)
        ->and(app(DocenteDelGrupo::class)($this->grupo->id))->toBeNull();
});

it('marks a minimum capacity above the maximum in the form instead of after saving', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreateGrupo::class)
        ->fillForm(formularioDeGrupo(['cupo_maximo' => 20, 'cupo_minimo' => 25]))
        ->call('create')
        ->assertHasFormErrors(['cupo_minimo' => 'El cupo mínimo no puede superar el cupo máximo.']);

    expect(Grupo::query()->where('codigo', 'ING-03-B')->exists())->toBeFalse();
});
