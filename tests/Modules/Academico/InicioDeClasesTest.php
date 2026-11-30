<?php

declare(strict_types=1);

use App\Modules\Academico\Actions\CambiarEstadoPeriodo;
use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Periodo;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 00:05', 'America/Lima'));
});

it('closes the open groups that reached their minimum when classes start and leaves the others open', function (): void {
    $periodo = Periodo::factory()->create(['estado' => EstadoPeriodo::MatriculaAbierta]);
    $completo = Grupo::factory()->for($periodo)->create(['cupo_minimo' => 2, 'matriculados' => 2]);
    $incompleto = Grupo::factory()->for($periodo)->create(['cupo_minimo' => 10, 'matriculados' => 3]);
    $programado = Grupo::factory()->for($periodo)->create(['estado' => EstadoGrupo::Programado, 'cupo_minimo' => 0]);
    $ajeno = Grupo::factory()->for(Periodo::factory()->create(['estado' => EstadoPeriodo::MatriculaAbierta]))->create(['cupo_minimo' => 0]);

    app(CambiarEstadoPeriodo::class)($periodo->id, EstadoPeriodo::EnCurso);

    expect($periodo->refresh()->estado)->toBe(EstadoPeriodo::EnCurso)
        ->and($completo->refresh()->estado)->toBe(EstadoGrupo::Cerrado)
        ->and($incompleto->refresh()->estado)->toBe(EstadoGrupo::Abierto)
        ->and($programado->refresh()->estado)->toBe(EstadoGrupo::Programado)
        ->and($ajeno->refresh()->estado)->toBe(EstadoGrupo::Abierto);
});

it('starts on their start date the periods nobody started, leaving the future ones', function (): void {
    $hoy = Periodo::factory()->create(['nombre' => 'Marzo 2027', 'estado' => EstadoPeriodo::MatriculaAbierta, 'fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-03-31', 'matricula_inicio' => '2027-02-20', 'matricula_fin' => '2027-03-05']);
    $atrasado = Periodo::factory()->create(['nombre' => 'Febrero 2027', 'estado' => EstadoPeriodo::MatriculaAbierta, 'fecha_inicio' => '2027-02-01', 'fecha_fin' => '2027-02-28', 'matricula_inicio' => '2027-01-20', 'matricula_fin' => '2027-02-05']);
    $futuro = Periodo::factory()->create(['nombre' => 'Abril 2027', 'estado' => EstadoPeriodo::MatriculaAbierta, 'fecha_inicio' => '2027-04-01', 'fecha_fin' => '2027-04-30', 'matricula_inicio' => '2027-02-25', 'matricula_fin' => '2027-04-05']);
    $planificado = Periodo::factory()->create(['nombre' => 'Enero 2027', 'estado' => EstadoPeriodo::Planificado, 'fecha_inicio' => '2027-01-01', 'fecha_fin' => '2027-01-31', 'matricula_inicio' => '2026-12-20', 'matricula_fin' => '2027-01-05']);
    $grupo = Grupo::factory()->for($hoy)->create(['cupo_minimo' => 0]);

    $this->artisan('academico:iniciar-clases')
        ->expectsOutput('Periodos iniciados: Febrero 2027, Marzo 2027')
        ->assertSuccessful();

    expect([$hoy->refresh()->estado, $atrasado->refresh()->estado, $futuro->refresh()->estado, $planificado->refresh()->estado])
        ->toBe([EstadoPeriodo::EnCurso, EstadoPeriodo::EnCurso, EstadoPeriodo::MatriculaAbierta, EstadoPeriodo::Planificado])
        ->and($grupo->refresh()->estado)->toBe(EstadoGrupo::Cerrado);
});

it('runs the start of classes every day shortly after midnight in Lima', function (): void {
    $tarea = collect(app(Schedule::class)->events())->first(fn (Event $evento): bool => str_ends_with((string) $evento->command, "'artisan' academico:iniciar-clases"));

    expect($tarea)->not->toBeNull()
        ->and([$tarea->expression, $tarea->timezone])->toBe(['5 0 * * *', 'America/Lima']);
});
