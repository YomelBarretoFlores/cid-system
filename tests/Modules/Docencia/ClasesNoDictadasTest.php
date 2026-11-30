<?php

declare(strict_types=1);

use App\Modules\Academico\Contracts\HorariosDeGrupos;
use App\Modules\Academico\Data\HorarioDeGrupo;
use App\Modules\Docencia\Actions\ConsolidarHorasDictadas;
use App\Modules\Docencia\Actions\ListarClasesNoDictadas;
use App\Modules\Docencia\Contracts\ClasesNoDictadasDeGrupos;
use App\Modules\Docencia\Data\ClaseNoDictada;
use App\Modules\Docencia\Data\ClaseProgramada;
use App\Modules\Docencia\Support\ClasesNoDictadas;
use Carbon\CarbonImmutable;
use Tests\Support\PortalDocente;

beforeEach(function (): void {
    [$this->usuario, $this->docente] = PortalDocente::docente();
    [$this->grupo, [$this->ana]] = PortalDocente::grupoConEstudiantes($this->docente, 'Alva');
    $this->horario = fn (): HorarioDeGrupo => app(HorariosDeGrupos::class)([$this->grupo->id])[$this->grupo->id];
    $this->fechas = fn (): array => array_map(fn (ClaseProgramada $clase): string => $clase->clave(), ClasesNoDictadas::de([($this->horario)()])[$this->grupo->id] ?? []);
});

it('counts a programmed class with no record only once its late-registration deadline has passed', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-03 20:00:00', 'America/Lima'));
    expect(($this->fechas)())->toBe([]);

    $this->travelTo(CarbonImmutable::parse('2027-03-03 20:00:01', 'America/Lima'));
    expect(($this->fechas)())->toBe(['2027-03-01|18:00']);

    $this->travelTo(CarbonImmutable::parse('2027-03-08 12:00', 'America/Lima'));
    expect(($this->fechas)())->toBe(['2027-03-01|18:00', '2027-03-03|18:00']);
});

it('never counts a recorded class or a class that has not happened', function (): void {
    PortalDocente::dictarClase($this->grupo, $this->docente, $this->usuario, [$this->ana->id => 'presente'], null, '2027-03-01');
    $this->travelTo(CarbonImmutable::parse('2027-03-08 12:00', 'America/Lima'));

    expect(($this->fechas)())->toBe(['2027-03-03|18:00']);

    $this->travelTo(CarbonImmutable::parse('2027-02-20 12:00', 'America/Lima'));

    expect(($this->fechas)())->toBe([]);
});

it('gives the count of every group given, zero included', function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-08 12:00', 'America/Lima'));

    expect(app(ClasesNoDictadasDeGrupos::class)([($this->horario)()]))->toBe([$this->grupo->id => 2]);

    PortalDocente::dictarClase($this->grupo, $this->docente, $this->usuario, [$this->ana->id => 'presente'], null, '2027-03-01');
    PortalDocente::dictarClase($this->grupo, $this->docente, $this->usuario, [$this->ana->id => 'presente'], null, '2027-03-03');
    $this->travelTo(CarbonImmutable::parse('2027-03-08 12:00', 'America/Lima'));

    expect(app(ClasesNoDictadasDeGrupos::class)([($this->horario)()]))->toBe([$this->grupo->id => 0]);
});

it('lists the classes not given for the coordination, filtered by period, teacher and group, and leaves out cancelled groups', function (): void {
    [, $otro] = PortalDocente::docente();
    [$otroGrupo] = PortalDocente::grupoConEstudiantes($otro, 'Zapata');
    $otroGrupo->update(['codigo' => 'ING-02-B']);
    $this->travelTo(CarbonImmutable::parse('2027-03-04 12:00', 'America/Lima'));
    $listar = app(ListarClasesNoDictadas::class);
    $filas = fn (array $filtros = []): array => array_map(fn (ClaseNoDictada $fila): array => [$fila->fecha->toDateString(), $fila->horario, $fila->grupo], $listar(...$filtros));

    expect($filas())->toBe([['2027-03-01', '18:00 – 20:00', 'ING-01-A'], ['2027-03-01', '18:00 – 20:00', 'ING-02-B']])
        ->and($filas(['docenteId' => $otro->id]))->toBe([['2027-03-01', '18:00 – 20:00', 'ING-02-B']])
        ->and($filas(['grupoId' => $this->grupo->id]))->toBe([['2027-03-01', '18:00 – 20:00', 'ING-01-A']])
        ->and($filas(['periodoId' => $this->grupo->periodo_id + 1000]))->toBe([])
        ->and($listar()[0]->docente)->not->toBe('—');

    $otroGrupo->update(['estado' => 'cancelado']);

    expect(array_column($filas(), 2))->toBe(['ING-01-A']);
});

it('adds no hours to the expediente for a class not given', function (): void {
    PortalDocente::dictarClase($this->grupo, $this->docente, $this->usuario, [$this->ana->id => 'presente'], [$this->ana->id => 'presente'], '2027-03-01');
    $this->travelTo(CarbonImmutable::parse('2027-03-08 12:00', 'America/Lima'));

    $expediente = app(ConsolidarHorasDictadas::class)(2027, 3, $this->docente->id)[0];

    expect(($this->fechas)())->toBe(['2027-03-03|18:00'])
        ->and($expediente->horasTotales())->toBe('2.00');
});
