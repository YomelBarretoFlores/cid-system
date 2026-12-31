<?php

declare(strict_types=1);

use App\Modules\Academico\Actions\AgregarPeriodoDePosgrado;
use App\Modules\Academico\Actions\AvanzarPeriodosDelMes;
use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Enums\PermisoAcademico;
use App\Modules\Academico\Enums\TipoDePeriodo;
use App\Modules\Academico\Filament\Resources\Periodos\Pages\CreatePeriodo;
use App\Modules\Academico\Filament\Resources\Periodos\Pages\EditPeriodo;
use App\Modules\Academico\Filament\Resources\Periodos\Pages\ListPeriodos;
use App\Modules\Academico\Filament\Resources\Periodos\PeriodoResource;
use App\Modules\Academico\Filament\Resources\Periodos\Schemas\PeriodoForm;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Periodo;
use App\Shared\Auth\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->gestor = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, ...PermisoAcademico::valores()]);
    $this->lector = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, PermisoAcademico::Ver->value]);
    $this->periodo = Periodo::factory()->create(['anio' => 2027, 'numero' => 3, 'nombre' => 'Marzo 2027']);
});

function datosDePeriodo(array $cambios = []): array
{
    return [
        'anio' => 2027,
        'numero' => 4,
        'nombre' => 'Abril 2027',
        'fecha_inicio' => '2027-04-01',
        'fecha_fin' => '2027-04-30',
        'matricula_inicio' => '2027-03-20',
        'matricula_fin' => '2027-04-05',
        ...$cambios,
    ];
}

it('keeps the period screens away from users without the academic read permission', function (): void {
    $ajeno = User::factory()->create()->givePermissionTo(User::ADMIN_PANEL_PERMISSION);

    $this->actingAs($ajeno)->get(PeriodoResource::getUrl('index'))->assertForbidden();
    $this->actingAs($ajeno)->get(PeriodoResource::getUrl('edit', ['record' => $this->periodo]))->assertForbidden();
});

it('lets readers list periods but not create or edit them', function (): void {
    $this->actingAs($this->lector)->get(PeriodoResource::getUrl('index'))->assertOk();
    $this->actingAs($this->lector)->get(PeriodoResource::getUrl('create'))->assertForbidden();
    $this->actingAs($this->lector)->get(PeriodoResource::getUrl('edit', ['record' => $this->periodo]))->assertForbidden();
});

it('lists periods with their dates, enrollment window and state', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(ListPeriodos::class)
        ->assertCanSeeTableRecords([$this->periodo])
        ->assertTableColumnFormattedStateSet('fecha_inicio', '01/03/2027', $this->periodo)
        ->assertTableColumnFormattedStateSet('matricula_fin', '05/03/2027', $this->periodo)
        ->assertTableColumnFormattedStateSet('estado', 'Planificado', $this->periodo);
});

it('filters periods by state and by year', function (): void {
    $enCurso = Periodo::factory()->create(['anio' => 2027, 'numero' => 5, 'estado' => EstadoPeriodo::EnCurso]);
    $otroAnio = Periodo::factory()->create(['anio' => 2028, 'numero' => 3, 'fecha_inicio' => '2028-03-01', 'fecha_fin' => '2028-03-31', 'matricula_inicio' => '2028-02-15', 'matricula_fin' => '2028-03-05']);
    $this->actingAs($this->gestor);

    Livewire::test(ListPeriodos::class)
        ->filterTable('estado', EstadoPeriodo::EnCurso->value)
        ->assertCanSeeTableRecords([$enCurso])
        ->assertCanNotSeeTableRecords([$this->periodo, $otroAnio])
        ->resetTableFilters()
        ->filterTable('anio', 2028)
        ->assertCanSeeTableRecords([$otroAnio])
        ->assertCanNotSeeTableRecords([$this->periodo, $enCurso]);
});

it('creates a planned period', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreatePeriodo::class)
        ->fillForm(datosDePeriodo())
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Periodo::query()->where('anio', 2027)->where('numero', 4)->sole())
        ->nombre->toBe('Abril 2027')
        ->estado->toBe(EstadoPeriodo::Planificado)
        ->fecha_fin->toDateString()->toBe('2027-04-30')
        ->matricula_inicio->toDateString()->toBe('2027-03-20');
});

it('refuses periods that break the calendar rules', function (array $cambios, string $campo): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreatePeriodo::class)
        ->fillForm(datosDePeriodo($cambios))
        ->call('create')
        ->assertHasFormErrors([$campo]);

    expect(Periodo::query()->count())->toBe(1);
})->with([
    'year before 2000' => [['anio' => 1999], 'anio'],
    'year after 2100' => [['anio' => 2101], 'anio'],
    'number zero' => [['numero' => 0], 'numero'],
    'number above twelve' => [['numero' => 13], 'numero'],
    'end on the start day' => [['fecha_fin' => '2027-04-01'], 'fecha_fin'],
    'end before the start' => [['fecha_fin' => '2027-03-31'], 'fecha_fin'],
    'enrollment ending before it starts' => [['matricula_fin' => '2027-03-19'], 'matricula_fin'],
    'enrollment ending after the period' => [['matricula_fin' => '2027-05-01'], 'matricula_fin'],
    'late enrollment ending with the regular one' => [['matricula_extemporanea_fin' => '2027-04-05'], 'matricula_extemporanea_fin'],
    'late enrollment ending after the period' => [['matricula_extemporanea_fin' => '2027-05-01'], 'matricula_extemporanea_fin'],
    'grade calendar without its end' => [['actas_inicio' => '2027-04-28'], 'actas_fin'],
    'grade calendar without its start' => [['actas_fin' => '2027-05-05'], 'actas_inicio'],
    'grade calendar ending before it starts' => [['actas_inicio' => '2027-04-28', 'actas_fin' => '2027-04-27'], 'actas_fin'],
]);

it('sets the grade calendar of a period, which may run past the end of classes', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreatePeriodo::class)
        ->fillForm(datosDePeriodo(['actas_inicio' => '2027-04-28', 'actas_fin' => '2027-05-05']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Periodo::query()->where('numero', 4)->sole())
        ->actas_inicio->toDateString()->toBe('2027-04-28')
        ->actas_fin->toDateString()->toBe('2027-05-05');
});

it('accepts an enrollment window of a single day ending with the period', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreatePeriodo::class)
        ->fillForm(datosDePeriodo(['matricula_inicio' => '2027-04-30', 'matricula_fin' => '2027-04-30']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Periodo::query()->count())->toBe(2);
});

it('refuses a repeated year and number', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreatePeriodo::class)
        ->fillForm(datosDePeriodo(['numero' => 3]))
        ->call('create')
        ->assertHasFormErrors(['numero' => PeriodoForm::PERIODO_REPETIDO]);

    expect(Periodo::query()->count())->toBe(1);
});

it('allows the same number in another year', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreatePeriodo::class)
        ->fillForm(datosDePeriodo(['anio' => 2028, 'numero' => 3, 'fecha_inicio' => '2028-03-01', 'fecha_fin' => '2028-03-31', 'matricula_inicio' => '2028-02-15', 'matricula_fin' => '2028-03-05']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Periodo::query()->where('numero', 3)->count())->toBe(2);
});

it('reports a period created by someone else at the same time as a form error', function (): void {
    $this->actingAs($this->gestor);
    Periodo::creating(function (Periodo $nuevo): void {
        DB::table('aca_periodos')->insert([
            'anio' => $nuevo->anio, 'numero' => $nuevo->numero, 'nombre' => 'Simultáneo',
            'fecha_inicio' => '2027-04-01', 'fecha_fin' => '2027-04-30', 'matricula_inicio' => '2027-03-20', 'matricula_fin' => '2027-04-05',
        ]);
    });

    Livewire::test(CreatePeriodo::class)
        ->fillForm(datosDePeriodo())
        ->call('create')
        ->assertHasFormErrors(['numero' => PeriodoForm::PERIODO_REPETIDO]);
});

it('edits a period keeping its number and state, without deleting it', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])
        ->assertActionDoesNotExist('delete')
        ->assertSchemaComponentDoesNotExist('estado')
        ->fillForm(['nombre' => 'Marzo regular 2027', 'fecha_fin' => '2027-04-02'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->periodo->refresh())
        ->nombre->toBe('Marzo regular 2027')
        ->numero->toBe(3)
        ->fecha_fin->toDateString()->toBe('2027-04-02')
        ->estado->toBe(EstadoPeriodo::Planificado);
});

it('offers only the actions that move a period to its next state, or back to enrollment while in progress', function (EstadoPeriodo $estado, array $visibles): void {
    $this->periodo->update(['estado' => $estado]);
    $this->actingAs($this->gestor);
    $pagina = Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()]);

    foreach (['abrirMatricula', 'iniciarClases', 'volverAMatricula', 'cerrar'] as $accion) {
        in_array($accion, $visibles, true) ? $pagina->assertActionVisible($accion) : $pagina->assertActionHidden($accion);
    }
})->with([
    'planned' => [EstadoPeriodo::Planificado, ['abrirMatricula']],
    'enrollment open' => [EstadoPeriodo::MatriculaAbierta, ['iniciarClases']],
    'in progress' => [EstadoPeriodo::EnCurso, ['volverAMatricula', 'cerrar']],
    'closed' => [EstadoPeriodo::Cerrado, []],
]);

it('goes back to enrollment open from the period page', function (): void {
    $this->periodo->update(['estado' => EstadoPeriodo::EnCurso]);
    $this->actingAs($this->gestor);

    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])
        ->assertActionExists('volverAMatricula', fn ($accion): bool => str_contains((string) $accion->getModalDescription(), 'Solo si ningún grupo tiene clases registradas.'))
        ->callAction('volverAMatricula')
        ->assertNotified('Matrícula abierta otra vez');

    expect($this->periodo->refresh()->estado)->toBe(EstadoPeriodo::MatriculaAbierta);
});

it('moves a period forward from the list and from its page', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(ListPeriodos::class)
        ->callAction(TestAction::make('abrirMatricula')->table($this->periodo))
        ->assertNotified('Matrícula abierta');
    expect($this->periodo->refresh()->estado)->toBe(EstadoPeriodo::MatriculaAbierta);

    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])
        ->callAction('iniciarClases')
        ->assertNotified('Periodo en curso')
        ->assertActionHidden('iniciarClases')
        ->assertActionVisible('cerrar');
    expect($this->periodo->refresh()->estado)->toBe(EstadoPeriodo::EnCurso);
});

it('does not run a state change that another user already made obsolete', function (): void {
    $this->actingAs($this->gestor);
    $pagina = Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()]);
    Periodo::query()->whereKey($this->periodo->id)->update(['estado' => EstadoPeriodo::EnCurso->value]);

    $pagina->callAction('abrirMatricula')
        ->assertNotNotified('Matrícula abierta');

    expect($this->periodo->refresh()->estado)->toBe(EstadoPeriodo::EnCurso);
});

it('hides the state changes from readers', function (): void {
    $this->actingAs($this->lector);

    Livewire::test(ListPeriodos::class)
        ->assertActionHidden(TestAction::make('abrirMatricula')->table($this->periodo));
});

it('reports a year and number taken by someone else while editing as a form error', function (): void {
    $this->actingAs($this->gestor);
    Periodo::updating(function (): void {
        DB::table('aca_periodos')->insert([
            'anio' => 2027, 'numero' => 9, 'nombre' => 'Simultáneo',
            'fecha_inicio' => '2027-09-01', 'fecha_fin' => '2027-09-30', 'matricula_inicio' => '2027-08-20', 'matricula_fin' => '2027-09-05',
        ]);
    });

    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])
        ->fillForm(['numero' => 9])
        ->call('save')
        ->assertHasFormErrors(['numero' => PeriodoForm::PERIODO_REPETIDO]);
});

it('names the start action after the period and, ahead of the start date, says the classes keep their calendar date', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-20 10:00', 'America/Lima'));
    $this->periodo->update(['estado' => EstadoPeriodo::MatriculaAbierta]);
    $this->actingAs($this->gestor);

    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])
        ->assertActionHasLabel('iniciarClases', 'Iniciar periodo')
        ->mountAction('iniciarClases')
        ->assertMountedActionModalSee('Las clases siguen empezando el 01/03/2027.');
});

it('explains why a period with open groups cannot be closed', function (): void {
    $this->periodo->update(['estado' => EstadoPeriodo::EnCurso]);
    Grupo::factory()->for($this->periodo)->create(['codigo' => 'ING-01-A', 'estado' => EstadoGrupo::Abierto]);
    $this->actingAs($this->gestor);

    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])
        ->callAction('cerrar')
        ->assertNotified('No se puede cerrar el periodo Marzo 2027 mientras tenga grupos abiertos: ING-01-A. Ciérralos o cancélalos antes.');

    expect($this->periodo->refresh()->estado)->toBe(EstadoPeriodo::EnCurso);
});

it('sets a late enrollment window after the regular one and lists its end', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreatePeriodo::class)
        ->fillForm(datosDePeriodo(['matricula_extemporanea_fin' => '2027-04-12']))
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertFormFieldExists('matricula_extemporanea_fin', fn ($campo): bool => $campo->getLabel() === 'Matrícula extemporánea hasta');

    $periodo = Periodo::query()->where('numero', 4)->sole();

    expect($periodo->matricula_extemporanea_fin?->toDateString())->toBe('2027-04-12');

    Livewire::test(ListPeriodos::class)
        ->assertTableColumnFormattedStateSet('matricula_extemporanea_fin', '12/04/2027', $periodo)
        ->assertTableColumnExists('matricula_extemporanea_fin', fn ($columna): bool => $columna->getLabel() === 'Matrícula extemporánea hasta');
});

it('starts classes closing the groups that reached their minimum and names the ones left open', function (): void {
    $this->periodo->update(['estado' => EstadoPeriodo::MatriculaAbierta]);
    $this->travelTo($this->periodo->matricula_fin->addDays(2));
    $completo = Grupo::factory()->for($this->periodo)->create(['codigo' => 'Grupo A', 'cupo_minimo' => 1, 'matriculados' => 1]);
    Grupo::factory()->for($this->periodo)->create(['codigo' => 'Grupo B', 'cupo_minimo' => 10, 'matriculados' => 3]);
    $this->actingAs($this->gestor);

    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])
        ->assertActionExists('iniciarClases', fn ($accion): bool => str_contains((string) $accion->getModalDescription(), 'Los grupos que llegaron a su cupo mínimo pasan a Cerrado.'))
        ->callAction('iniciarClases')
        ->assertNotified('Quedaron abiertos por no llegar a su cupo mínimo: Grupo B (3 de 10). Ciérralos para iniciarlos de todas formas, o cancélalos.');

    expect($completo->refresh()->estado)->toBe(EstadoGrupo::Cerrado)
        ->and($this->periodo->refresh()->estado)->toBe(EstadoPeriodo::EnCurso);
});

it('starts classes keeping the enrollment open until its last day and says until when', function (): void {
    $this->periodo->update(['estado' => EstadoPeriodo::MatriculaAbierta]);
    $this->travelTo($this->periodo->matricula_fin->subDay());
    $hasta = $this->periodo->matricula_fin->format('d/m/Y');
    $completo = Grupo::factory()->for($this->periodo)->create(['codigo' => 'Grupo A', 'cupo_minimo' => 1, 'matriculados' => 1]);
    Grupo::factory()->for($this->periodo)->create(['codigo' => 'Grupo B', 'cupo_minimo' => 10, 'matriculados' => 3]);
    $this->actingAs($this->gestor);

    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])
        ->assertActionExists('iniciarClases', fn ($accion): bool => str_contains((string) $accion->getModalDescription(), "La matrícula sigue abierta hasta el {$hasta}"))
        ->callAction('iniciarClases')
        ->assertNotified("Aún no llegan a su cupo mínimo: Grupo B (3 de 10). Siguen recibiendo matrículas hasta el {$hasta}.");

    expect($completo->refresh()->estado)->toBe(EstadoGrupo::Abierto)
        ->and($this->periodo->refresh()->estado)->toBe(EstadoPeriodo::EnCurso);
});

it('creates the period of the month and the one of Posgrado from a single form, proposing three months', function (): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreatePeriodo::class)
        ->fillForm(datosDePeriodo(['matricula_extemporanea_fin' => '2027-04-12']))
        ->assertDontSee('Fin de clases de Posgrado')
        ->set('data.con_posgrado', true)
        ->assertSchemaStateSet(['posgrado_fecha_fin' => '2027-06-30'])
        ->fillForm(['posgrado_fecha_fin' => '2027-07-09', 'posgrado_actas_inicio' => '2027-07-05', 'posgrado_actas_fin' => '2027-07-14'])
        ->call('create')
        ->assertHasNoFormErrors();

    $mensual = Periodo::query()->where(['anio' => 2027, 'numero' => 4, 'tipo' => 'mensual'])->sole();

    expect($mensual)->nombre->toBe('Abril 2027')->fecha_fin->toDateString()->toBe('2027-04-30')
        ->and($mensual->delMismoMes())
        ->nombre->toBe('Posgrado: Abril 2027 a Julio 2027')
        ->tipo->toBe(TipoDePeriodo::Nivel)
        ->estado->toBe(EstadoPeriodo::Planificado)
        ->fecha_inicio->toDateString()->toBe('2027-04-01')
        ->fecha_fin->toDateString()->toBe('2027-07-09')
        ->matricula_inicio->toDateString()->toBe('2027-03-20')
        ->matricula_fin->toDateString()->toBe('2027-04-05')
        ->matricula_extemporanea_fin->toDateString()->toBe('2027-04-12')
        ->actas_fin->toDateString()->toBe('2027-07-14');
});

it('creates neither period when the Posgrado dates are refused', function (array $cambios): void {
    $this->actingAs($this->gestor);

    Livewire::test(CreatePeriodo::class)
        ->fillForm(datosDePeriodo())
        ->set('data.con_posgrado', true)
        ->fillForm($cambios)
        ->call('create');

    expect(Periodo::query()->count())->toBe(1);
})->with([
    'without the end of classes' => [['posgrado_fecha_fin' => null]],
    'ending before the enrollment' => [['posgrado_fecha_fin' => '2027-04-03']],
    'acta dates without their end' => [['posgrado_actas_inicio' => '2027-06-28']],
]);

it('adds Posgrado later to a month that has none, once', function (): void {
    $this->actingAs($this->gestor);
    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])
        ->mountAction('agregarPosgrado')
        ->assertActionDataSet(['fecha_fin' => '2027-05-31'])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertNotified('Periodo de Posgrado creado');

    expect($this->periodo->delMismoMes()?->nombre)->toBe('Posgrado: Marzo 2027 a Mayo 2027');
    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])->assertActionHidden('agregarPosgrado');
    Livewire::test(EditPeriodo::class, ['record' => $this->periodo->delMismoMes()?->getRouteKey()])->assertActionHidden('agregarPosgrado');
});

it('opens and starts both periods of the month at once and closes only the chosen one', function (): void {
    $posgrado = app(AgregarPeriodoDePosgrado::class)($this->periodo->id, ['fecha_fin' => '2027-05-31']);
    $this->travelTo(CarbonImmutable::parse('2027-03-08 09:00', 'America/Lima'));
    $this->actingAs($this->gestor);
    $avanzar = fn (string $accion) => Livewire::test(EditPeriodo::class, ['record' => $this->periodo->getRouteKey()])
        ->assertActionExists($accion, fn ($boton): bool => str_contains((string) $boton->getModalDescription(), 'Se aplica también a «Posgrado: Marzo 2027 a Mayo 2027».') === ($accion !== 'cerrar'))
        ->callAction($accion);
    $estados = fn (): array => [$this->periodo->refresh()->estado, $posgrado->refresh()->estado];

    $avanzar('abrirMatricula');
    expect($estados())->toBe([EstadoPeriodo::MatriculaAbierta, EstadoPeriodo::MatriculaAbierta]);

    $avanzar('iniciarClases');
    expect($estados())->toBe([EstadoPeriodo::EnCurso, EstadoPeriodo::EnCurso]);

    $avanzar('cerrar');
    expect($estados())->toBe([EstadoPeriodo::Cerrado, EstadoPeriodo::EnCurso]);
});

it('moves a period alone when the other one of the month starts another day or is in another state', function (array $cambios): void {
    $posgrado = app(AgregarPeriodoDePosgrado::class)($this->periodo->id, ['fecha_fin' => '2027-05-31']);
    $posgrado->update($cambios);

    app(AvanzarPeriodosDelMes::class)($this->periodo->id, EstadoPeriodo::MatriculaAbierta);

    expect($this->periodo->refresh()->estado)->toBe(EstadoPeriodo::MatriculaAbierta)
        ->and($posgrado->refresh()->estado)->toBe($cambios['estado'] ?? EstadoPeriodo::Planificado);
})->with([
    'another start' => [['fecha_inicio' => '2027-03-08']],
    'another state' => [['estado' => EstadoPeriodo::EnCurso]],
]);
