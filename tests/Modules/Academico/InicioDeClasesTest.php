<?php

declare(strict_types=1);

use App\Modules\Academico\Actions\CambiarEstadoPeriodo;
use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Periodo;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\Support\OfertaAcademica;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 00:05', 'America/Lima'));
});

it('closes the open groups that reached their minimum when classes start after the enrollment ended and leaves the others open', function (): void {
    $periodo = Periodo::factory()->create(['estado' => EstadoPeriodo::MatriculaAbierta, 'matricula_fin' => '2027-02-28']);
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

it('starts on its start date a period nobody started, leaving the earlier and future ones', function (): void {
    $hoy = Periodo::factory()->create(['nombre' => 'Marzo 2027', 'estado' => EstadoPeriodo::MatriculaAbierta, 'fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-03-31', 'matricula_inicio' => '2027-02-20', 'matricula_fin' => '2027-02-28']);
    $atrasado = Periodo::factory()->create(['nombre' => 'Febrero 2027', 'estado' => EstadoPeriodo::MatriculaAbierta, 'fecha_inicio' => '2027-02-01', 'fecha_fin' => '2027-02-28', 'matricula_inicio' => '2027-01-20', 'matricula_fin' => '2027-02-05']);
    $futuro = Periodo::factory()->create(['nombre' => 'Abril 2027', 'estado' => EstadoPeriodo::MatriculaAbierta, 'fecha_inicio' => '2027-04-01', 'fecha_fin' => '2027-04-30', 'matricula_inicio' => '2027-02-25', 'matricula_fin' => '2027-04-05']);
    $planificado = Periodo::factory()->create(['nombre' => 'Enero 2027', 'estado' => EstadoPeriodo::Planificado, 'fecha_inicio' => '2027-01-01', 'fecha_fin' => '2027-01-31', 'matricula_inicio' => '2026-12-20', 'matricula_fin' => '2027-01-05']);
    $grupo = Grupo::factory()->for($hoy)->create(['cupo_minimo' => 0]);

    $this->artisan('academico:iniciar-clases')
        ->expectsOutput('Periodos iniciados: Marzo 2027')
        ->assertSuccessful();

    expect([$hoy->refresh()->estado, $atrasado->refresh()->estado, $futuro->refresh()->estado, $planificado->refresh()->estado])
        ->toBe([EstadoPeriodo::EnCurso, EstadoPeriodo::MatriculaAbierta, EstadoPeriodo::MatriculaAbierta, EstadoPeriodo::Planificado])
        ->and($grupo->refresh()->estado)->toBe(EstadoGrupo::Cerrado);
});

it('runs the start of classes every day shortly after midnight in Lima', function (): void {
    $tarea = collect(app(Schedule::class)->events())->first(fn (Event $evento): bool => str_ends_with((string) $evento->command, "'artisan' academico:iniciar-clases"));

    expect($tarea)->not->toBeNull()
        ->and([$tarea->expression, $tarea->timezone])->toBe(['5 0 * * *', 'America/Lima']);
});

it('goes back to enrollment open while no class was recorded, reopening its closed groups', function (): void {
    $periodo = Periodo::factory()->create(['estado' => EstadoPeriodo::EnCurso]);
    $cerrado = Grupo::factory()->for($periodo)->create(['estado' => EstadoGrupo::Cerrado]);
    OfertaAcademica::prepararParaAbrir($cerrado);
    $abierto = Grupo::factory()->for($periodo)->create(['estado' => EstadoGrupo::Abierto]);
    $cancelado = Grupo::factory()->for($periodo)->create(['estado' => EstadoGrupo::Cancelado]);

    app(CambiarEstadoPeriodo::class)($periodo->id, EstadoPeriodo::MatriculaAbierta);

    expect($periodo->refresh()->estado)->toBe(EstadoPeriodo::MatriculaAbierta)
        ->and($cerrado->refresh()->estado)->toBe(EstadoGrupo::Abierto)
        ->and($abierto->refresh()->estado)->toBe(EstadoGrupo::Abierto)
        ->and($cancelado->refresh()->estado)->toBe(EstadoGrupo::Cancelado);
});

it('refuses to go back to enrollment once a group of the period recorded a class, changing nothing', function (): void {
    $periodo = Periodo::factory()->create(['nombre' => 'Marzo 2027', 'estado' => EstadoPeriodo::EnCurso]);
    $dictado = Grupo::factory()->for($periodo)->create(['codigo' => 'Grupo A', 'estado' => EstadoGrupo::Cerrado]);
    $otro = Grupo::factory()->for($periodo)->create(['estado' => EstadoGrupo::Cerrado]);
    OfertaAcademica::registrarClase($dictado);

    expect(fn () => app(CambiarEstadoPeriodo::class)($periodo->id, EstadoPeriodo::MatriculaAbierta))
        ->toThrow(ReglaDeNegocioIncumplida::class, 'No se puede volver a matrícula abierta en el periodo Marzo 2027: el grupo Grupo A ya tiene clases registradas.')
        ->and($periodo->refresh()->estado)->toBe(EstadoPeriodo::EnCurso)
        ->and($otro->refresh()->estado)->toBe(EstadoGrupo::Cerrado);
});
