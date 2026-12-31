<?php

declare(strict_types=1);

use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Models\Ciclo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Horario;
use App\Modules\Academico\Models\Idioma;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Matricula\Livewire\Matricularse;
use App\Modules\Matricula\Models\Matricula;
use App\Modules\Pagos\Enums\TipoConcepto;
use App\Modules\Pagos\Models\Concepto;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Personas\Models\Persona;
use App\Shared\Auth\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Tests\Support\ActasFinales;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->persona = Persona::factory()->create(['user_id' => $this->user->id]);
    $this->idioma = Idioma::factory()->create(['nombre' => 'Inglés']);
    $this->ciclo1 = Ciclo::factory()->for($this->idioma)->create(['numero' => 1]);
    $this->periodo = Periodo::factory()->conMatriculaAbierta()->create();
    $this->grupo = Grupo::factory()->for($this->periodo)->for($this->ciclo1)->create(['codigo' => 'ING-I-A', 'cupo_maximo' => 20]);
    $this->concepto = Concepto::factory()->create(['nombre' => 'Derecho de matrícula', 'tipo' => TipoConcepto::Matricula]);
    $this->pago = Pago::factory()->validado()->for($this->concepto)->create(['persona_id' => $this->persona->id, 'numero_operacion' => 'OP-111']);
});

it('shows the open groups of the enabled cycle in one formal table per language with schedule and live vacancies', function (): void {
    Horario::factory()->for($this->grupo)->create(['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '10:00']);
    Grupo::factory()->for($this->periodo)->for(Ciclo::factory()->for($this->idioma)->state(['numero' => 2]))->create(['codigo' => 'ING-II-A']);

    $this->actingAs($this->user)
        ->get(route('estudiante.matricula'))
        ->assertOk()
        ->assertSeeInOrder(['Elige tu grupo', 'Inglés', 'Elegir', 'Grupo', 'Ciclo', 'Horario', 'Modalidad', 'Aula', 'Vacantes'])
        ->assertSeeInOrder(['aria-label="Elegir el grupo ING-I-A"', 'ING-I-A', 'Ciclo 1 · Básico', 'Lun, 08:00–10:00', 'Presencial', 'Por asignar', '>20</td>'], false)
        ->assertSee('<table class="tabla-portal">', false)
        ->assertSee('wire:poll.15s.visible', false)
        ->assertDontSee('ING-II-A');
});

it('tells which period each group belongs to and when its classes started, and hides one with its acta closed', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-03 10:00', 'America/Lima'));
    $this->periodo->update(['nombre' => 'Marzo 2027', 'estado' => EstadoPeriodo::EnCurso, 'matricula_inicio' => '2027-02-15', 'matricula_fin' => '2027-02-27', 'matricula_extemporanea_fin' => '2027-03-10', 'fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-03-31']);

    $this->actingAs($this->user)->get(route('estudiante.matricula'))->assertOk()->assertSeeTextInOrder(['ING-I-A', 'Marzo 2027 · en clases desde el 1 de marzo']);

    ActasFinales::cerrarLaDe($this->grupo);

    $this->get(route('estudiante.matricula'))->assertOk()->assertDontSeeText('ING-I-A');
});

it('marks a group without vacancies and disables its choice', function (): void {
    Grupo::factory()->for($this->periodo)->for($this->ciclo1)->create(['codigo' => 'ING-I-B', 'cupo_minimo' => 1, 'cupo_maximo' => 5, 'matriculados' => 5]);

    $html = (string) $this->actingAs($this->user)
        ->get(route('estudiante.matricula'))
        ->assertOk()
        ->assertSeeInOrder(['ING-I-B', 'Sin vacantes'])
        ->getContent();

    expect($html)->toMatch('/<input(?=[^>]*aria-label="Elegir el grupo ING-I-B")(?=[^>]*\sdisabled)[^>]*>/')
        ->not->toMatch('/<input(?=[^>]*aria-label="Elegir el grupo ING-I-A")(?=[^>]*\sdisabled)[^>]*>/');
});

it('tells a student who meets every requirement that they can enroll, with the checklist and the period summary', function (): void {
    $this->actingAs($this->user)
        ->get(route('estudiante.matricula'))
        ->assertOk()
        ->assertSeeInOrder(['Puedes matricularte este periodo', 'Periodo de matrícula abierto', 'Pago de matrícula validado y sin usar', 'Grupos de tu ciclo con vacantes'])
        ->assertSeeInOrder(['Periodo', $this->periodo->nombre, 'Pagos disponibles', '1', 'Vacantes en tu ciclo', '20'])
        ->assertSeeInOrder(['Pago que se usará', 'Elige tu grupo', 'Matricularme'])
        ->assertDontSee('No puedes matricularte este periodo');
});

it('tells an already enrolled student so and sends them to my enrollments instead of offering groups', function (): void {
    Matricula::factory()->activa()->create(['persona_id' => $this->persona->id, 'grupo_id' => $this->grupo->id, 'pago_id' => $this->pago->id]);

    $this->actingAs($this->user)
        ->get(route('estudiante.matricula'))
        ->assertOk()
        ->assertSee('Ya estás matriculado este periodo')
        ->assertSee(route('estudiante.matriculas'))
        ->assertDontSee('Elige tu grupo')
        ->assertDontSee('Matricularme');
});

it('enrolls the student with an unused validated payment and opens my enrollments', function (): void {
    Livewire::actingAs($this->user)
        ->test(Matricularse::class)
        ->set('grupo', (string) $this->grupo->id)
        ->set('pago', (string) $this->pago->id)
        ->call('matricularme')
        ->assertHasNoErrors()
        ->assertRedirect(route('estudiante.matriculas'));

    expect(Matricula::query()->sole())
        ->persona_id->toBe($this->persona->id)
        ->grupo_id->toBe($this->grupo->id)
        ->pago_id->toBe($this->pago->id)
        ->and($this->grupo->refresh()->matriculados)->toBe(1)
        ->and(session('estado'))->toBe('Te matriculaste en el grupo ING-I-A.');
});

it('shows the business refusal and enrolls nothing', function (): void {
    $componente = Livewire::actingAs($this->user)
        ->test(Matricularse::class)
        ->set('grupo', (string) $this->grupo->id)
        ->set('pago', (string) $this->pago->id);
    $this->grupo->forceFill(['matriculados' => 20])->save();

    $componente->call('matricularme')
        ->assertHasErrors(['matricula' => 'El grupo no tiene vacantes disponibles.'])
        ->assertSee('El grupo no tiene vacantes disponibles.')
        ->assertNoRedirect();

    expect(Matricula::query()->exists())->toBeFalse()
        ->and($this->grupo->refresh()->matriculados)->toBe(20);
});

it('offers only payments not used by an enrollment', function (): void {
    Pago::factory()->validado()->for($this->concepto)->create(['persona_id' => $this->persona->id, 'numero_operacion' => 'OP-222']);
    Matricula::factory()->create(['persona_id' => $this->persona->id, 'pago_id' => $this->pago->id]);

    Livewire::actingAs($this->user)
        ->test(Matricularse::class)
        ->assertSee('OP-222')
        ->assertDontSee('OP-111')
        ->set('grupo', (string) $this->grupo->id)
        ->set('pago', (string) $this->pago->id)
        ->call('matricularme')
        ->assertHasErrors(['pago']);
});

it('refuses a payment of another person without enrolling', function (): void {
    $ajeno = Pago::factory()->validado()->for($this->concepto)->create();

    Livewire::actingAs($this->user)
        ->test(Matricularse::class)
        ->set('grupo', (string) $this->grupo->id)
        ->set('pago', (string) $ajeno->id)
        ->call('matricularme')
        ->assertHasErrors(['pago']);

    expect(Matricula::query()->exists())->toBeFalse();
});

it('asks a student without a validated enrollment payment to register one', function (): void {
    $sinPago = User::factory()->create();
    $persona = Persona::factory()->create(['user_id' => $sinPago->id]);
    Pago::factory()->pendiente()->for($this->concepto)->create(['persona_id' => $persona->id]);

    Livewire::actingAs($sinPago)
        ->test(Matricularse::class)
        ->assertSee('No puedes matricularte este periodo')
        ->assertSee('Aún no tienes un pago de matrícula validado.')
        ->assertSee(route('estudiante.pagos'))
        ->assertDontSee('Matricularme');
});

it('sends guests of the enrollment pages to the portal sign-in', function (string $ruta): void {
    $this->get(route($ruta))->assertRedirect(route('ingresar'));
})->with(['estudiante.matricula', 'estudiante.matriculas']);

it('refuses the enrollment pages to an account without a student record', function (string $ruta): void {
    $this->actingAs(User::factory()->create())
        ->get(route($ruta))
        ->assertForbidden();
})->with(['estudiante.matricula', 'estudiante.matriculas']);

it('hides the payment and the group choice while the enrollment period is closed', function (): void {
    $this->periodo->update(['matricula_inicio' => now()->subDays(20)->toDateString(), 'matricula_fin' => now()->subDays(10)->toDateString()]);

    $this->actingAs($this->user)
        ->get(route('estudiante.matricula'))
        ->assertOk()
        ->assertSee('No puedes matricularte este periodo')
        ->assertDontSee('Pago que se usará')
        ->assertDontSee('Elige tu grupo')
        ->assertDontSee('ING-I-A')
        ->assertDontSee('Matricularme');
});

it('tells a student with an active enrollment that they are enrolled once the enrollment closed, and lists the requirements for the next one', function (): void {
    Matricula::factory()->activa()->create(['persona_id' => $this->persona->id, 'grupo_id' => $this->grupo->id, 'pago_id' => $this->pago->id]);
    $this->periodo->update(['matricula_inicio' => now()->subDays(20)->toDateString(), 'matricula_fin' => now()->subDays(10)->toDateString()]);

    $this->actingAs($this->user)
        ->get(route('estudiante.matricula'))
        ->assertOk()
        ->assertSeeInOrder(['Ya estás matriculado este periodo', 'Inglés · Ciclo 1', 'ING-I-A', 'Mis matrículas', 'Para tu próxima matrícula', 'Periodo de matrícula abierto'])
        ->assertSee(route('estudiante.matriculas'))
        ->assertDontSee('No puedes matricularte este periodo');
});
