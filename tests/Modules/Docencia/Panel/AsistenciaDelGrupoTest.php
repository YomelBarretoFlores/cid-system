<?php

declare(strict_types=1);

use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Horario;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Docencia\Enums\EstadoAsistencia;
use App\Modules\Docencia\Filament\Docente\Pages\AsistenciaDelGrupo;
use App\Modules\Docencia\Models\Asistencia;
use App\Modules\Docencia\Models\ClaseDictada;
use App\Modules\Docencia\Models\Delegado;
use App\Modules\Docencia\Models\Docente;
use App\Modules\Matricula\Models\Matricula;
use App\Modules\Personas\Models\Persona;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Js;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Pest\Expectation;
use Tests\Support\PortalDocente;

beforeEach(function (): void {
    Filament::setCurrentPanel('docente');
    $this->travelTo(CarbonImmutable::parse('2027-03-10 18:05', 'America/Lima'));
    [$this->usuario, $this->docente] = PortalDocente::docente();
    $periodo = Periodo::factory()->create(['fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-04-25']);
    $this->grupo = Grupo::factory()->create(['codigo' => 'ING-01-A', 'periodo_id' => $periodo->id, 'estado' => EstadoGrupo::Abierto]);
    Horario::factory()->for($this->grupo)->create(['dia_semana' => 1, 'hora_inicio' => '18:00', 'hora_fin' => '20:00']);
    Horario::factory()->for($this->grupo)->create(['dia_semana' => 3, 'hora_inicio' => '18:00', 'hora_fin' => '20:00']);
    PortalDocente::asignar($this->grupo, $this->docente);
    $this->ana = Matricula::factory()->create(['grupo_id' => $this->grupo->id, 'persona_id' => Persona::factory()->create(['apellido_paterno' => 'Quispe', 'apellido_materno' => 'Rojas', 'nombres' => 'Ana'])->id, 'matriculado_en' => '2027-02-20 15:00:00+00']);
    $this->luis = Matricula::factory()->create(['grupo_id' => $this->grupo->id, 'persona_id' => Persona::factory()->create(['apellido_paterno' => 'Álvarez', 'apellido_materno' => 'Mejía', 'nombres' => 'Luis'])->id, 'matriculado_en' => '2027-02-20 15:00:00+00']);
});

function clasesDeLaLista(Testable $pagina): array
{
    preg_match_all('/<button[^>]*data-clase="([^"]+)"[^>]*>(.*?)<\/button>/s', $pagina->html(), $items, PREG_SET_ORDER);

    return collect($items)->mapWithKeys(fn (array $item): array => [$item[1] => trim((string) preg_replace('/\s+/', ' ', strip_tags($item[2])))])->all();
}

function filaDe(string $html, string $nombre): string
{
    $limpio = (string) preg_replace(['/<!--.*?-->/s', '/\s+/', '/> </'], ['', ' ', '><'], $html);

    return preg_match('/<tr>(?:(?!<\/tr>).)*'.preg_quote($nombre, '/').'.*?<\/tr>/s', $limpio, $fila) === 1 ? $fila[0] : '';
}

it('links the roll call from the list of groups', function (): void {
    $this->actingAs($this->usuario)
        ->get(route('filament.docente.pages.mis-grupos'))
        ->assertSee(route('filament.docente.pages.grupos.asistencia', $this->grupo->id));
});

it('lists every class of the period, oldest first, and the students in alphabetical order', function (): void {
    $this->actingAs($this->usuario)
        ->get(route('filament.docente.pages.grupos.asistencia', $this->grupo->id))
        ->assertOk()
        ->assertSeeInOrder(['Asistencia del grupo ING-01-A', 'N.º', 'Apellidos y nombres', 'Inicio', 'Cierre', 'Álvarez Mejía, Luis', 'Quispe Rojas, Ana']);

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->tap(fn (Testable $pagina): Expectation => expect(array_keys(clasesDeLaLista($pagina)))->toHaveCount(16)->and(array_slice(array_keys(clasesDeLaLista($pagina)), 0, 5))->toBe(['2027-03-01|18:00', '2027-03-03|18:00', '2027-03-08|18:00', '2027-03-10|18:00', '2027-03-15|18:00']))
        ->tap(fn (Testable $pagina): Expectation => expect(clasesDeLaLista($pagina))->toMatchArray([
            '2027-03-01|18:00' => 'Lun 01/03 18:00 a 20:00 No dictada',
            '2027-03-03|18:00' => 'Mié 03/03 18:00 a 20:00 No dictada',
            '2027-03-08|18:00' => 'Lun 08/03 18:00 a 20:00',
            '2027-03-10|18:00' => 'Mié 10/03 18:00 a 20:00',
            '2027-03-15|18:00' => 'Lun 15/03 18:00 a 20:00 Aún no empieza',
            '2027-04-21|18:00' => 'Mié 21/04 18:00 a 20:00 Aún no empieza',
        ]))
        ->assertSeeHtml('data-clase="2027-03-10|18:00" aria-current="true"')
        ->assertSeeHtml('data-clase="2027-03-08|18:00" aria-current="false"');
});

it('does not label as not given a recorded class or one still inside its late-registration deadline', function (): void {
    PortalDocente::dictarClase($this->grupo, $this->docente, $this->usuario, [$this->ana->id => 'presente', $this->luis->id => 'presente'], null, '2027-03-01');
    $this->travelTo(CarbonImmutable::parse('2027-03-04 12:00', 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->tap(fn (Testable $pagina): Expectation => expect(clasesDeLaLista($pagina))
            ->toHaveKey('2027-03-01|18:00', 'Lun 01/03 18:00 a 20:00 sin llamado de cierre')
            ->toHaveKey('2027-03-03|18:00', 'Mié 03/03 18:00 a 20:00'));
});

it('starts a new roll call with everyone present and saves the marked states', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSet('clase', '2027-03-10|18:00')
        ->assertSet('estados', [$this->luis->id => 'presente', $this->ana->id => 'presente'])
        ->set("estados.{$this->ana->id}", 'falta')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertNotified('Llamado de inicio del miércoles 10/03/2027 de 18:00 a 20:00 guardado.');

    $clase = ClaseDictada::query()->sole();

    expect($clase->fecha->toDateString())->toBe('2027-03-10')
        ->and($clase->llamado_inicio_en?->setTimezone('America/Lima')->format('H:i'))->toBe('18:05')
        ->and($clase->registrado_por)->toBe($this->usuario->id)
        ->and(Asistencia::query()->where('clase_id', $clase->id)->pluck('estado', 'matricula_id')->map->value->all())->toEqualCanonicalizing([$this->ana->id => 'falta', $this->luis->id => 'presente']);
});

it('shows the two calls of a class as steps, the opening one first', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSeeHtml('data-pasos-del-llamado')
        ->assertSeeInOrder(['1', 'Llamado de inicio', 'En curso', '2', 'Llamado de cierre', 'Pendiente']);
});

it('marks every student present with one click on the opening call, without saving', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertActionVisible(TestAction::make('todosPresentes')->schemaComponent('estudiantes'))
        ->set("estados.{$this->ana->id}", 'falta')
        ->set("estados.{$this->luis->id}", 'falta')
        ->callAction(TestAction::make('todosPresentes')->schemaComponent('estudiantes'))
        ->assertSet('estados', [$this->luis->id => 'presente', $this->ana->id => 'presente']);

    expect(ClaseDictada::query()->count())->toBe(0);
});

it('loads the saved states when an earlier class is chosen and marks it as recorded', function (): void {
    $clase = ClaseDictada::query()->create(['grupo_id' => $this->grupo->id, 'fecha' => '2027-03-08', 'hora_inicio' => '18:00', 'hora_fin' => '20:00', 'docente_id' => $this->docente->id, 'registrado_por' => $this->usuario->id]);
    Asistencia::query()->create(['clase_id' => $clase->id, 'matricula_id' => $this->ana->id, 'estado' => 'falta']);
    Asistencia::query()->create(['clase_id' => $clase->id, 'matricula_id' => $this->luis->id, 'estado' => 'presente']);

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->tap(fn (Testable $pagina): Expectation => expect(clasesDeLaLista($pagina)['2027-03-08|18:00'])->toBe('Lun 08/03 18:00 a 20:00 registrada'))
        ->call('seleccionar', '2027-03-08|18:00')
        ->assertSet('clase', '2027-03-08|18:00')
        ->assertSet('estados', [$this->luis->id => 'presente', $this->ana->id => 'falta'])
        ->assertSeeHtml('data-clase="2027-03-08|18:00" aria-current="true"')
        ->assertSeeHtml('data-marca="'.$this->ana->id.'" aria-pressed="false"');
});

it('hides a group the teacher does not have now', function (): void {
    PortalDocente::asignar($this->grupo, Docente::factory()->create());

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertNotFound();

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => Grupo::factory()->create()->id])
        ->assertNotFound();
});

it('shows and logs a rejected roll call', function (): void {
    Log::spy();
    $pagina = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id]);
    $this->grupo->update(['estado' => EstadoGrupo::Finalizado]);
    $mensaje = 'El grupo ING-01-A está Finalizado; la asistencia solo se registra en grupos abiertos o cerrados.';

    $pagina->call('guardar')->assertNotified($mensaje);

    expect(ClaseDictada::query()->count())->toBe(0);
    Log::shouldHaveReceived('info')->with('Regla de negocio incumplida.', Mockery::on(fn (array $contexto): bool => $contexto['regla'] === $mensaje))->once();
});

it('stops showing the attendance once the group moves to another teacher', function (): void {
    $pagina = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id]);
    PortalDocente::asignar($this->grupo, Docente::factory()->create());

    $pagina->set('clase', '2027-03-08|18:00')->assertNotFound();
});

it('lists for an earlier class only the students enrolled by then', function (): void {
    Matricula::factory()->create(['grupo_id' => $this->grupo->id, 'persona_id' => Persona::factory()->create(['apellido_paterno' => 'Zapata', 'nombres' => 'Rosa'])->id, 'matriculado_en' => '2027-03-09 15:00:00+00']);

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSee('Zapata')
        ->set('clase', '2027-03-08|18:00')
        ->assertDontSee('Zapata')
        ->assertSet('estados', [$this->luis->id => 'presente', $this->ana->id => 'presente']);
});

it('tells the teacher when no class has been held yet', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-02-20 12:00', 'America/Lima'));

    $this->actingAs($this->usuario)
        ->get(route('filament.docente.pages.grupos.asistencia', $this->grupo->id))
        ->assertOk()
        ->assertSee('Este grupo todavía no tiene clases para registrar.');
});

it('ignores a class that is not in the schedule instead of failing', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->set('clase', 'no-es-fecha|18:00')
        ->assertOk()
        ->assertSee('Quispe Rojas, Ana')
        ->call('guardar')
        ->assertNotified('La fecha o la hora de la clase no es válida.');

    expect(ClaseDictada::query()->count())->toBe(0);
});

it('refuses a class key with extra parts instead of saving the class it starts with', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->set('clase', '2027-03-10|18:00|x')
        ->call('guardar')
        ->assertNotified('La fecha o la hora de la clase no es válida.');

    expect(ClaseDictada::query()->count())->toBe(0);
});

it('lists the class of today greyed before its first call opens and keeps the previous class active', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-10 17:49', 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSet('clase', '2027-03-08|18:00')
        ->tap(fn (Testable $pagina): Expectation => expect(clasesDeLaLista($pagina)['2027-03-10|18:00'])->toBe('Mié 10/03 18:00 a 20:00 Aún no empieza'))
        ->assertSeeHtml('data-clase="2027-03-10|18:00" aria-current="false"');
});

it('disables the future classes and never lets one be recorded', function (): void {
    $pagina = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id]);

    expect($pagina->html())->toMatch('/<button[^>]*disabled[^>]*data-clase="2027-03-15\|18:00"/')
        ->and($pagina->html())->not->toMatch('/<button[^>]*disabled[^>]*data-clase="2027-03-10\|18:00"/');

    $pagina->call('seleccionar', '2027-03-15|18:00')->assertSet('clase', '2027-03-10|18:00');
    $pagina->set('clase', '2027-03-15|18:00')->call('guardar')->assertNotified('La fecha o la hora de la clase no es válida.');

    expect(ClaseDictada::query()->count())->toBe(0);
});

it('chooses the active class by date and time', function (string $ahora, string $esperada): void {
    $this->travelTo(CarbonImmutable::parse($ahora, 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSet('clase', $esperada)
        ->assertSeeHtml("data-clase=\"{$esperada}\" aria-current=\"true\"")
        ->assertSeeHtml('x-init="$nextTick(() =>');
})->with([
    'during the start window' => ['2027-03-10 18:05', '2027-03-10|18:00'],
    'during the closing window' => ['2027-03-10 19:50', '2027-03-10|18:00'],
    'after the calls' => ['2027-03-10 22:00', '2027-03-10|18:00'],
    'on a day without class' => ['2027-03-11 12:00', '2027-03-10|18:00'],
    'a day before the next class' => ['2027-03-14 09:00', '2027-03-10|18:00'],
    'when the next class opens' => ['2027-03-15 17:50', '2027-03-15|18:00'],
]);

it('labels each class with its state', function (): void {
    $clase = fn (string $fecha, array $datos = []): ClaseDictada => ClaseDictada::query()->create(['grupo_id' => $this->grupo->id, 'fecha' => $fecha, 'hora_inicio' => '18:00', 'hora_fin' => '20:00', 'docente_id' => $this->docente->id, 'registrado_por' => $this->usuario->id, ...$datos]);
    $clase('2027-03-10', ['llamado_inicio_en' => now()]);
    $clase('2027-03-08', ['registro_posterior' => true]);
    $clase('2027-03-03', ['llamado_inicio_en' => '2027-03-03 23:00:00+00', 'llamado_cierre_en' => '2027-03-04 00:50:00+00', 'confirmacion' => 'confirmada', 'confirmada_por_matricula_id' => $this->ana->id, 'confirmada_en' => '2027-03-04 01:00:00+00']);

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->tap(fn (Testable $pagina): Expectation => expect(clasesDeLaLista($pagina))->toMatchArray([
            '2027-03-10|18:00' => 'Mié 10/03 18:00 a 20:00 con llamado de inicio',
            '2027-03-08|18:00' => 'Lun 08/03 18:00 a 20:00 registro posterior',
            '2027-03-03|18:00' => 'Mié 03/03 18:00 a 20:00 confirmada',
            '2027-03-01|18:00' => 'Lun 01/03 18:00 a 20:00 No dictada',
            '2027-03-15|18:00' => 'Lun 15/03 18:00 a 20:00 Aún no empieza',
        ]));
});

it('takes the second call for every student, so one absent at the start can be marked present', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->set("estados.{$this->ana->id}", 'falta')
        ->call('guardar');
    $this->travelTo(CarbonImmutable::parse('2027-03-10 19:50', 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSee('Guardar llamado de cierre')
        ->assertSee(['Quispe Rojas, Ana', 'Álvarez Mejía, Luis'])
        ->assertSet('estados', [$this->luis->id => 'presente', $this->ana->id => 'falta'])
        ->set("estados.{$this->ana->id}", 'presente')
        ->set("estados.{$this->luis->id}", 'falta')
        ->set('tema', 'Saludos y presentaciones')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertNotified('Llamado de cierre del miércoles 10/03/2027 de 18:00 a 20:00 guardado.');

    $clase = ClaseDictada::query()->sole();

    expect($clase->llamado_cierre_en?->setTimezone('America/Lima')->format('H:i'))->toBe('19:50')
        ->and($clase->confirmacion?->value)->toBe('pendiente')
        ->and(Asistencia::query()->where('clase_id', $clase->id)->pluck('estado_cierre', 'matricula_id')->map(fn ($estado): ?string => $estado?->value)->all())
        ->toEqualCanonicalizing([$this->ana->id => 'presente', $this->luis->id => 'falta']);
});

it('takes the closing call alone when the first call was missed and marks the class so teachers can tell', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-10 20:10', 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSee(['Guardar llamado de cierre', 'No se tomó el llamado de inicio'])
        ->set('tema', 'Saludos y presentaciones')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertNotified('Llamado de cierre del miércoles 10/03/2027 de 18:00 a 20:00 guardado.')
        ->tap(fn (Testable $pagina): Expectation => expect(clasesDeLaLista($pagina)['2027-03-10|18:00'])->toBe('Mié 10/03 18:00 a 20:00 por confirmar · sin llamado de inicio'));

    $clase = ClaseDictada::query()->sole();

    expect([$clase->llamado_inicio_en, $clase->confirmacion?->value])->toBe([null, 'pendiente'])
        ->and(Asistencia::query()->where('clase_id', $clase->id)->count())->toBe(2);
});

it('completes a class with only the first call by registro posterior from the page, inside the deadline', function (): void {
    Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->set('tema', 'Saludos')->call('guardar');
    $this->travelTo(CarbonImmutable::parse('2027-03-10 20:31', 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSee(['Guardar registro posterior', 'completa la clase sin llamado de cierre', 'Plazo hasta el 12/03/2027 a las 20:00.'])
        ->set("estados.{$this->ana->id}", 'falta')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertNotified('Registro posterior del miércoles 10/03/2027 de 18:00 a 20:00 guardado.');

    expect(Asistencia::query()->where('matricula_id', $this->ana->id)->first()?->only(['estado', 'estado_cierre']))->toBe(['estado' => EstadoAsistencia::Presente, 'estado_cierre' => EstadoAsistencia::Falta]);
});

it('records an earlier class not taken in its windows as registro posterior', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->set('clase', '2027-03-08|18:00')
        ->assertSee('Registro posterior: un solo llamado, sin confirmación del delegado.')
        ->assertSee('Guardar registro posterior')
        ->set('tema', 'El alfabeto')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertNotified('Registro posterior del lunes 08/03/2027 de 18:00 a 20:00 guardado.');

    expect(ClaseDictada::query()->sole()->only(['registro_posterior', 'llamado_inicio_en', 'confirmacion', 'tema']))->toBe(['registro_posterior' => true, 'llamado_inicio_en' => null, 'confirmacion' => null, 'tema' => 'El alfabeto']);
});

it('shows a class whose calls and registro posterior deadline are over without a way to save it', function (): void {
    Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->call('guardar');
    $this->travelTo(CarbonImmutable::parse('2027-03-12 20:01', 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSee('Los llamados de esta clase ya cerraron.')
        ->assertDontSee('Guardar llamado')
        ->assertSee('Quispe Rojas, Ana');
});

it('designates the delegate of the group from the attendance page', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSee('Este grupo todavía no tiene delegado.')
        ->callAction('designarDelegado', data: ['matricula' => $this->ana->id])
        ->assertHasNoErrors()
        ->assertNotified('Delegado del grupo: Quispe Rojas, Ana.');

    expect(Delegado::query()->sole()->only(['grupo_id', 'matricula_id', 'designado_por']))->toBe(['grupo_id' => $this->grupo->id, 'matricula_id' => $this->ana->id, 'designado_por' => $this->usuario->id]);
});

it('shows and logs a rejected delegate designation', function (): void {
    Log::spy();
    $pagina = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id]);
    $this->grupo->update(['estado' => EstadoGrupo::Finalizado]);
    $mensaje = 'El grupo ING-01-A está Finalizado; el delegado solo se designa en grupos abiertos o cerrados.';

    $pagina->callAction('designarDelegado', data: ['matricula' => $this->ana->id])->assertNotified($mensaje);

    expect(Delegado::query()->count())->toBe(0);
    Log::shouldHaveReceived('info')->with('Regla de negocio incumplida.', Mockery::on(fn (array $contexto): bool => $contexto['regla'] === $mensaje))->once();
});

it('corrects a class saved before the two calls as plain attendance, not as registro posterior', function (): void {
    $clase = ClaseDictada::query()->create(['grupo_id' => $this->grupo->id, 'fecha' => '2027-03-08', 'hora_inicio' => '18:00', 'hora_fin' => '20:00', 'docente_id' => $this->docente->id, 'registrado_por' => $this->usuario->id]);
    Asistencia::query()->create(['clase_id' => $clase->id, 'matricula_id' => $this->ana->id, 'estado' => 'presente']);
    Asistencia::query()->create(['clase_id' => $clase->id, 'matricula_id' => $this->luis->id, 'estado' => 'presente']);

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->set('clase', '2027-03-08|18:00')
        ->assertDontSee('Registro posterior: un solo llamado')
        ->set("estados.{$this->luis->id}", 'falta')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertNotified('Asistencia del lunes 08/03/2027 de 18:00 a 20:00 guardada.');

    expect($clase->refresh())->registro_posterior->toBeFalse()->llamado_inicio_en->toBeNull()
        ->and(Asistencia::query()->where('matricula_id', $this->luis->id)->value('estado')->value)->toBe('falta');
});

it('designates an alternate next to the delegate and shows both under the title', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->callAction('designarDelegado', data: ['matricula' => $this->ana->id, 'alterno' => $this->luis->id])
        ->assertHasNoErrors()
        ->assertNotified('Delegado del grupo: Quispe Rojas, Ana. Alterno: Álvarez Mejía, Luis.')
        ->assertSee('Alterno:');

    expect(Delegado::query()->sole()->only(['matricula_id', 'alterno_matricula_id']))->toBe(['matricula_id' => $this->ana->id, 'alterno_matricula_id' => $this->luis->id]);
});

it('shows that the group has no alternate and refuses the delegate as its own alternate', function (): void {
    $pagina = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id]);

    $pagina->callAction('designarDelegado', data: ['matricula' => $this->ana->id])->assertSeeInOrder(['Delegado:', 'Quispe Rojas, Ana', 'Sin alterno']);
    $pagina->callAction('designarDelegado', data: ['matricula' => $this->ana->id, 'alterno' => $this->ana->id])->assertNotified('El alterno debe ser distinto del delegado.');
});

it('clears the alternate and says so when the delegate becomes the former alternate', function (): void {
    $pagina = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id]);
    $pagina->callAction('designarDelegado', data: ['matricula' => $this->ana->id, 'alterno' => $this->luis->id]);

    $pagina->callAction('designarDelegado', data: ['matricula' => $this->luis->id, 'alterno' => $this->luis->id])
        ->assertHasNoErrors()
        ->assertNotified('Delegado del grupo: Álvarez Mejía, Luis. El alterno anterior quedó sin designar.');

    expect(Delegado::query()->sole()->only(['matricula_id', 'alterno_matricula_id']))->toBe(['matricula_id' => $this->luis->id, 'alterno_matricula_id' => null]);
});

it('shows one P or A toggle per student that flips with a click and saves what is shown', function (): void {
    $pagina = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id]);

    $pagina->assertSeeHtml('data-marca="'.$this->ana->id.'" aria-pressed="true"')
        ->call('alternar', $this->ana->id)
        ->assertSet("estados.{$this->ana->id}", 'falta')
        ->assertSet("estados.{$this->luis->id}", 'presente')
        ->assertSeeHtml('data-marca="'.$this->ana->id.'" aria-pressed="false"')
        ->assertSeeHtml('data-marca="'.$this->luis->id.'" aria-pressed="true"')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertNotified('Llamado de inicio del miércoles 10/03/2027 de 18:00 a 20:00 guardado.')
        ->call('alternar', $this->ana->id)
        ->assertSet("estados.{$this->ana->id}", 'presente');

    expect(Asistencia::query()->where('matricula_id', $this->ana->id)->value('estado')->value)->toBe('falta');
});

it('flips a student in the closing call and saves it', function (): void {
    Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->call('guardar');
    $this->travelTo(CarbonImmutable::parse('2027-03-10 19:50', 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->call('alternar', $this->luis->id)
        ->assertSet("estados.{$this->luis->id}", 'falta')
        ->set('tema', 'Saludos')
        ->call('guardar')
        ->assertHasNoErrors();

    expect(Asistencia::query()->where('matricula_id', $this->luis->id)->value('estado_cierre')->value)->toBe('falta');
});

it('renders a closed class without toggles and ignores a flip', function (): void {
    Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->call('guardar');
    $this->travelTo(CarbonImmutable::parse('2027-03-12 20:01', 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertDontSeeHtml('data-marca=')
        ->assertSee(['Quispe Rojas, Ana', 'Presente'])
        ->call('alternar', $this->ana->id)
        ->assertSet("estados.{$this->ana->id}", 'presente');
});

it('selects a class from the list and keeps the topic of that class', function (): void {
    $clase = ClaseDictada::query()->create(['grupo_id' => $this->grupo->id, 'fecha' => '2027-03-08', 'hora_inicio' => '18:00', 'hora_fin' => '20:00', 'docente_id' => $this->docente->id, 'registrado_por' => $this->usuario->id, 'tema' => 'El alfabeto', 'registro_posterior' => true]);
    Asistencia::query()->create(['clase_id' => $clase->id, 'matricula_id' => $this->ana->id, 'estado_cierre' => 'falta']);
    Asistencia::query()->create(['clase_id' => $clase->id, 'matricula_id' => $this->luis->id, 'estado_cierre' => 'presente']);

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->call('guardar')
        ->assertNotified('Llamado de inicio del miércoles 10/03/2027 de 18:00 a 20:00 guardado.')
        ->call('seleccionar', '2027-03-08|18:00')
        ->assertSet('tema', 'El alfabeto')
        ->assertSet('estados', [$this->luis->id => 'presente', $this->ana->id => 'falta']);
});

it('shows the saved marks as a table with the number, the name and the two calls', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSeeInOrder(['N.º', 'Apellidos y nombres', 'Inicio', 'Cierre', '1', 'Álvarez Mejía, Luis', '2', 'Quispe Rojas, Ana']);
});

it('edits only the closing column during the closing window and shows the start marks read-only', function (): void {
    Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->set("estados.{$this->ana->id}", 'falta')->call('guardar');
    $this->travelTo(CarbonImmutable::parse('2027-03-10 19:50', 'America/Lima'));

    $html = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->html();

    expect(filaDe($html, 'Quispe Rojas, Ana'))->toMatch('/<td class="centro"><span[^>]*aria-hidden="true">A<\/span><span class="sr-only">Ausente<\/span><\/td><td class="centro"><button/')
        ->and(substr_count($html, 'data-marca='))->toBe(2);
});

it('edits only the start column during the start window and shows the closing column empty', function (): void {
    $html = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->html();

    expect(filaDe($html, 'Quispe Rojas, Ana'))->toMatch('/<td class="centro"><button[^>]*> ?P ?(?:<span class="sr-only"[^>]*>[^<]*<\/span>)?<\/button><\/td><td class="centro"><span[^>]*aria-label="Sin llamado">—<\/span>/')
        ->and(substr_count($html, 'data-marca='))->toBe(2);
});

it('shows both saved columns read-only on a closed class', function (): void {
    $clase = ClaseDictada::query()->create(['grupo_id' => $this->grupo->id, 'fecha' => '2027-03-08', 'hora_inicio' => '18:00', 'hora_fin' => '20:00', 'docente_id' => $this->docente->id, 'registrado_por' => $this->usuario->id, 'llamado_inicio_en' => '2027-03-08 23:05:00+00', 'llamado_cierre_en' => '2027-03-09 00:55:00+00', 'confirmacion' => 'confirmada', 'confirmada_por_matricula_id' => $this->ana->id, 'confirmada_en' => '2027-03-09 01:00:00+00']);
    Asistencia::query()->create(['clase_id' => $clase->id, 'matricula_id' => $this->ana->id, 'estado' => 'falta', 'estado_cierre' => 'presente']);
    Asistencia::query()->create(['clase_id' => $clase->id, 'matricula_id' => $this->luis->id, 'estado' => 'presente', 'estado_cierre' => 'presente']);

    $html = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->call('seleccionar', '2027-03-08|18:00')->html();

    expect(filaDe($html, 'Quispe Rojas, Ana'))->toMatch('/>A<\/span><span class="sr-only">Ausente<\/span>.*>P<\/span><span class="sr-only">Presente<\/span>/')
        ->and($html)->not->toContain('data-marca=');
});

it('keeps what a save stores and its message unchanged when it comes from the toggles', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->call('alternar', $this->ana->id)
        ->call('guardar')
        ->assertNotified('Llamado de inicio del miércoles 10/03/2027 de 18:00 a 20:00 guardado.');

    $clase = ClaseDictada::query()->where(['grupo_id' => $this->grupo->id, 'fecha' => '2027-03-10'])->sole();

    expect($clase)->docente_id->toBe($this->docente->id)->registrado_por->toBe($this->usuario->id)->llamado_inicio_en->not->toBeNull()->registro_posterior->toBeFalse()
        ->and(Asistencia::query()->where('clase_id', $clase->id)->get()->mapWithKeys(fn (Asistencia $fila): array => [$fila->matricula_id => $fila->estado])->sortKeys()->all())
        ->toEqual(collect([$this->ana->id => EstadoAsistencia::Falta, $this->luis->id => EstadoAsistencia::Presente])->sortKeys()->all());
});

it('shows a rejected rule as a danger notification and no callout', function (): void {
    $pagina = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id]);
    $this->grupo->update(['estado' => EstadoGrupo::Finalizado]);

    $pagina->call('guardar')
        ->assertNotified(Notification::make()->danger()->title('El grupo ING-01-A está Finalizado; la asistencia solo se registra en grupos abiertos o cerrados.'))
        ->assertDontSeeHtml('fi-callout');
});

it('renders the unsaved-changes guard with an empty counter and the saved states as baseline', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSet('estadosBase', [$this->luis->id => 'presente', $this->ana->id => 'presente'])
        ->assertSeeHtml('data-cambios x-text="texto"></p>')
        ->assertSeeHtml('x-bind:data-sin-guardar="cambiada('.$this->ana->id.')"');
});

it('keeps the baseline while the teacher edits and moves it to the saved states after saving', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->set("estados.{$this->ana->id}", 'falta')
        ->assertSet('estadosBase', [$this->luis->id => 'presente', $this->ana->id => 'presente'])
        ->call('guardar')
        ->assertSet('estadosBase', [$this->luis->id => 'presente', $this->ana->id => 'falta'])
        ->assertSet('estados', [$this->luis->id => 'presente', $this->ana->id => 'falta']);
});

it('loads the baseline of the selected class, not the previous one', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->set("estados.{$this->ana->id}", 'falta')
        ->call('seleccionar', '2027-03-08|18:00')
        ->assertSet('estadosBase', [$this->luis->id => 'presente', $this->ana->id => 'presente'])
        ->assertSet('estados', [$this->luis->id => 'presente', $this->ana->id => 'presente']);
});

it('confirms leaving with unsaved changes in an in-app modal, never a native dialog', function (): void {
    $this->actingAs($this->usuario)
        ->get(route('filament.docente.pages.grupos.asistencia', $this->grupo->id))
        ->assertOk()
        ->assertSeeInOrder(['Tienes cambios sin guardar', 'Si sales ahora, se perderán los cambios que no guardaste.', 'Seguir editando', 'Salir sin guardar'])
        ->assertDontSee('window.confirm', false);
});

function encabezadosDe(Testable $pagina): array
{
    preg_match_all('/<th[^>]*>(.*?)<\/th>/s', $pagina->html(), $celdas);

    return array_map(fn (string $celda): string => trim(strip_tags($celda)), $celdas[1]);
}

it('flags a class never saved and clears the flag after the first save', function (): void {
    $pagina = Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSet('sinGuardar', true)
        ->assertSeeHtml(Js::from('Asistencia aún no guardada')->toHtml());

    $pagina->call('guardar')->assertSet('sinGuardar', false);
    $pagina->set("estados.{$this->ana->id}", 'falta')->assertSet('sinGuardar', false);
});

it('does not flag a closed class or a class with nothing to save', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-12 20:01', 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSet('sinGuardar', false)
        ->call('seleccionar', '2027-03-15|18:00')
        ->assertSet('sinGuardar', false);
});

it('does not flag a future class, which cannot even be opened', function (): void {
    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->call('seleccionar', '2027-03-15|18:00')
        ->assertSet('clase', '2027-03-10|18:00')
        ->assertSet('sinGuardar', true);

    $this->travelTo(CarbonImmutable::parse('2027-03-10 12:00', 'America/Lima'));

    Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->assertSet('clase', '2027-03-08|18:00')
        ->call('seleccionar', '2027-03-10|18:00')
        ->assertSet('clase', '2027-03-08|18:00');
});

it('shows one editable Registro posterior column for a class with no start call', function (): void {
    $pagina = Livewire::actingAs($this->usuario)
        ->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])
        ->call('seleccionar', '2027-03-08|18:00');

    expect(encabezadosDe($pagina))->toBe(['N.º', 'Apellidos y nombres', 'Registro posterior'])
        ->and(substr_count($pagina->html(), 'data-marca='))->toBe(2);
});

it('shows Inicio read-only and an editable Registro posterior when it completes a class with only the start call', function (): void {
    Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->set('tema', 'Saludos')->call('guardar');
    $this->travelTo(CarbonImmutable::parse('2027-03-10 20:31', 'America/Lima'));

    $pagina = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id]);

    expect(encabezadosDe($pagina))->toBe(['N.º', 'Apellidos y nombres', 'Inicio', 'Registro posterior'])
        ->and(filaDe($pagina->html(), 'Quispe Rojas, Ana'))->toMatch('/<td class="centro"><span[^>]*aria-hidden="true">P<\/span><span class="sr-only">Presente<\/span><\/td><td class="centro"><button/');
});

it('keeps the registro posterior headers when the saved class is viewed later', function (): void {
    $pagina = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id]);
    $pagina->call('seleccionar', '2027-03-08|18:00')->set('tema', 'El alfabeto')->call('guardar');

    expect(encabezadosDe($pagina))->toBe(['N.º', 'Apellidos y nombres', 'Registro posterior'])
        ->and(substr_count($pagina->html(), 'data-marca='))->toBe(2);

    $this->travelTo(CarbonImmutable::parse('2027-03-12 20:01', 'America/Lima'));

    $cerrada = Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->call('seleccionar', '2027-03-08|18:00');

    expect(encabezadosDe($cerrada))->toBe(['N.º', 'Apellidos y nombres', 'Registro posterior'])
        ->and($cerrada->html())->not->toContain('data-marca=');
});

it('keeps Inicio and Cierre for the normal start and closing calls', function (): void {
    expect(encabezadosDe(Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])))->toBe(['N.º', 'Apellidos y nombres', 'Inicio', 'Cierre']);

    Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])->call('guardar');
    $this->travelTo(CarbonImmutable::parse('2027-03-10 19:50', 'America/Lima'));

    expect(encabezadosDe(Livewire::actingAs($this->usuario)->test(AsistenciaDelGrupo::class, ['grupo' => $this->grupo->id])))->toBe(['N.º', 'Apellidos y nombres', 'Inicio', 'Cierre']);
});
