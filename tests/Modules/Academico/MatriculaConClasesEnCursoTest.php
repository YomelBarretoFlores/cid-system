<?php

declare(strict_types=1);

use App\Modules\Academico\Actions\CambiarEstadoGrupo;
use App\Modules\Academico\Actions\CambiarEstadoPeriodo;
use App\Modules\Academico\Contracts\MatriculaExtemporanea;
use App\Modules\Academico\Contracts\OfertaDeMatricula;
use App\Modules\Academico\Contracts\OfertaPublica;
use App\Modules\Academico\Contracts\ReservaDeVacante;
use App\Modules\Academico\Contracts\VentanasDeMatricula;
use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Models\Ciclo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Periodo;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;
use Tests\Support\OfertaAcademica;

// Classes from March 1, regular enrollment until February 27 and late enrollment until March 10.
beforeEach(function (): void {
    $this->periodo = Periodo::factory()->create([
        'nombre' => 'Marzo 2027', 'estado' => EstadoPeriodo::MatriculaAbierta, 'fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-03-31',
        'matricula_inicio' => '2027-02-15', 'matricula_fin' => '2027-02-27', 'matricula_extemporanea_fin' => '2027-03-10',
    ]);
    $this->completo = Grupo::factory()->for($this->periodo)->for(Ciclo::factory()->create(['numero' => 1]))->create(['codigo' => 'ING-A', 'cupo_minimo' => 2, 'matriculados' => 3]);
    $this->incompleto = Grupo::factory()->for($this->periodo)->create(['codigo' => 'ING-B', 'cupo_minimo' => 10, 'matriculados' => 3]);
});

function enLaFecha(string $fecha): void
{
    test()->travelTo(CarbonImmutable::parse($fecha, 'America/Lima'));
}

function iniciarElPeriodo(): void
{
    enLaFecha('2027-03-01 00:05');
    test()->artisan('academico:iniciar-clases')->assertSuccessful();
    expect(test()->periodo->refresh()->estado)->toBe(EstadoPeriodo::EnCurso);
}

it('keeps taking enrollments after classes start, until the last day of the window', function (): void {
    iniciarElPeriodo();

    enLaFecha('2027-03-10 22:00');
    app(ReservaDeVacante::class)($this->completo->id);

    expect($this->completo->refresh())->estado->toBe(EstadoGrupo::Abierto)->matriculados->toBe(4)
        ->and(array_column(app(OfertaDeMatricula::class)([]), 'codigo'))->toContain('ING-A')
        ->and(app(VentanasDeMatricula::class)()[0]->abierta)->toBeTrue()
        ->and(app(MatriculaExtemporanea::class)(CarbonImmutable::today('America/Lima')))->toBeTrue();
});

it('stops the day after the window and closes the groups that reached their minimum', function (): void {
    iniciarElPeriodo();
    enLaFecha('2027-03-11 00:05');

    expect(fn () => app(ReservaDeVacante::class)($this->completo->id))->toThrow(ReglaDeNegocioIncumplida::class, 'La matrícula de este grupo no está abierta.')
        ->and(app(VentanasDeMatricula::class)())->toBe([]);

    $this->artisan('academico:iniciar-clases')->expectsOutput('Matrículas terminadas: Marzo 2027')->assertSuccessful();

    expect($this->completo->refresh()->estado)->toBe(EstadoGrupo::Cerrado)
        ->and($this->incompleto->refresh()->estado)->toBe(EstadoGrupo::Abierto);
});

it('closes the complete groups on the start itself when the window is already over', function (): void {
    $this->periodo->update(['matricula_extemporanea_fin' => null]);
    iniciarElPeriodo();

    expect($this->completo->refresh()->estado)->toBe(EstadoGrupo::Cerrado)
        ->and($this->incompleto->refresh()->estado)->toBe(EstadoGrupo::Abierto);
});

it('reopens a group of a period in progress only while the window lasts', function (): void {
    iniciarElPeriodo();
    OfertaAcademica::prepararParaAbrir($this->completo);
    app(CambiarEstadoGrupo::class)($this->completo->id, EstadoGrupo::Cerrado);
    app(CambiarEstadoGrupo::class)($this->completo->id, EstadoGrupo::Abierto);
    expect($this->completo->refresh()->estado)->toBe(EstadoGrupo::Abierto);

    app(CambiarEstadoGrupo::class)($this->completo->id, EstadoGrupo::Cerrado);
    enLaFecha('2027-03-11 08:00');
    expect(fn () => app(CambiarEstadoGrupo::class)($this->completo->id, EstadoGrupo::Abierto))->toThrow(ReglaDeNegocioIncumplida::class, 'su matrícula ya terminó');
});

it('closes the period with its complete groups even if nothing closed them after the window', function (): void {
    iniciarElPeriodo();
    enLaFecha('2027-03-31 18:00');
    $this->incompleto->forceFill(['matriculados' => 10])->save();

    app(CambiarEstadoPeriodo::class)($this->periodo->id, EstadoPeriodo::Cerrado);

    expect([$this->completo->refresh()->estado, $this->incompleto->refresh()->estado])->toBe([EstadoGrupo::Finalizado, EstadoGrupo::Finalizado]);
});

it('publishes a period in progress while it takes enrollments, unless the next one is already open', function (): void {
    iniciarElPeriodo();
    enLaFecha('2027-03-05 10:00');
    expect(app(OfertaPublica::class)()?->periodo)->toBe('Marzo 2027')->and(app(OfertaPublica::class)()?->matriculaAbierta)->toBeTrue();

    Periodo::factory()->create([
        'nombre' => 'Abril 2027', 'estado' => EstadoPeriodo::MatriculaAbierta, 'fecha_inicio' => '2027-04-01', 'fecha_fin' => '2027-04-30',
        'matricula_inicio' => '2027-03-04', 'matricula_fin' => '2027-03-31',
    ]);
    expect(app(OfertaPublica::class)()?->periodo)->toBe('Abril 2027');
});
