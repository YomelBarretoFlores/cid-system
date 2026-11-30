<?php

declare(strict_types=1);

use App\Modules\Docencia\Contracts\AsistenciaDeMatricula;
use App\Modules\Docencia\Data\AsistenciaDeClase;
use App\Modules\Docencia\Data\SesionDeAsistencia;
use App\Modules\Docencia\Enums\EstadoDeSesion;
use App\Modules\Docencia\Models\ClaseDictada;
use Carbon\CarbonImmutable;
use Tests\Support\PortalDocente;
use Tests\Support\ReportesDelEstudiante;

it('lists every class of the student with both calls, the effective state and the class state, and totals over held classes and the count of classes not given', function (): void {
    $escenario = ReportesDelEstudiante::escenario();

    $asistencia = app(AsistenciaDeMatricula::class)($escenario['matricula']->id, $escenario['matricula']->grupo_id);

    expect(array_map(fn (AsistenciaDeClase $clase): array => [
        $clase->fecha->toDateString(), $clase->horario, $clase->inicio->etiqueta(), $clase->cierre?->etiqueta(), $clase->efectivo->etiqueta(), $clase->estadoDeLaClase,
    ], $asistencia->clases))->toBe([
        ['2027-03-01', '18:00 – 20:00', 'Presente', 'Presente', 'Presente', 'sin confirmar'],
        ['2027-03-03', '18:00 – 20:00', 'Presente', 'Ausente', 'Ausente', 'sin confirmar'],
        ['2027-03-08', '18:00 – 20:00', 'Presente', 'Presente', 'Presente', 'sin confirmar'],
    ])->and($asistencia)
        ->programadas->toBe(10)
        ->dictadas->toBe(3)
        ->presentes->toBe(2)
        ->faltas->toBe(1)
        ->noDictadas->toBe(5)
        ->and($asistencia->porcentajeSobreDictadas())->toBe(67);
});

it('counts the programmed classes of the whole period before it ends and leaves out other students', function (): void {
    [$usuario, $docente] = PortalDocente::docente();
    [$grupo, [$ana, $beto]] = PortalDocente::grupoConEstudiantes($docente, 'Alva', 'Bravo');
    PortalDocente::dictarClase($grupo, $docente, $usuario, [$ana->id => 'presente', $beto->id => 'falta']);
    $this->travelTo(CarbonImmutable::parse('2027-03-11 09:00', 'America/Lima'));

    $asistencia = app(AsistenciaDeMatricula::class)($beto->id, $grupo->id);

    expect($asistencia)->programadas->toBe(16)->noDictadas->toBe(3)->dictadas->toBe(1)->faltas->toBe(1)->presentes->toBe(0)
        ->and($asistencia->clases[0]->cierre)->toBeNull()
        ->and($asistencia->clases[0]->estadoDeLaClase)->toBe('sin llamado de cierre')
        ->and($asistencia->porcentajeSobreDictadas())->toBe(0);
});

it('has no percentages without classes', function (): void {
    [, $docente] = PortalDocente::docente();
    [$grupo, [$ana]] = PortalDocente::grupoConEstudiantes($docente, 'Alva');

    $asistencia = app(AsistenciaDeMatricula::class)($ana->id, $grupo->id);

    expect($asistencia)->dictadas->toBe(0)->programadas->toBe(16)->noDictadas->toBe(0)
        ->and($asistencia->porcentajeSobreDictadas())->toBeNull();
});

it('gives the topic of each class, empty for a class saved before topics existed', function (): void {
    $escenario = ReportesDelEstudiante::escenario();
    ClaseDictada::query()->where('fecha', '2027-03-01')->update(['tema' => null]);

    $asistencia = app(AsistenciaDeMatricula::class)($escenario['matricula']->id, $escenario['matricula']->grupo_id);

    expect(array_map(fn (AsistenciaDeClase $clase): array => [$clase->fecha->toDateString(), $clase->tema], $asistencia->clases))->toBe([
        ['2027-03-01', null],
        ['2027-03-03', 'Saludos y presentaciones'],
        ['2027-03-08', 'Saludos y presentaciones'],
    ]);
});

it('counts for a late enrollee only the classes not given since the enrollment date', function (): void {
    [, $docente] = PortalDocente::docente();
    [$grupo, [$ana, $beto]] = PortalDocente::grupoConEstudiantes($docente, 'Alva', 'Bravo');
    $beto->update(['matriculado_en' => CarbonImmutable::parse('2027-03-08 10:00', 'America/Lima')]);
    $this->travelTo(CarbonImmutable::parse('2027-03-11 09:00', 'America/Lima'));

    expect(app(AsistenciaDeMatricula::class)($ana->id, $grupo->id)->noDictadas)->toBe(3)
        ->and(app(AsistenciaDeMatricula::class)($beto->id, $grupo->id)->noDictadas)->toBe(1);
});

it('lists every session of the period by week, with the effective state of held classes, classes not given and classes still to come', function (): void {
    $escenario = ReportesDelEstudiante::escenario();

    $asistencia = app(AsistenciaDeMatricula::class)($escenario['matricula']->id, $escenario['matricula']->grupo_id);
    $sesiones = array_map(fn (SesionDeAsistencia $sesion): array => [$sesion->fecha->toDateString(), $sesion->semana, $sesion->estado], $asistencia->sesiones);

    expect($sesiones)->toHaveCount(10)
        ->and(array_slice($sesiones, 0, 3))->toBe([
            ['2027-03-01', 1, EstadoDeSesion::Presente],
            ['2027-03-03', 1, EstadoDeSesion::Ausente],
            ['2027-03-08', 2, EstadoDeSesion::Presente],
        ])
        ->and(array_count_values(array_map(fn (array $sesion): string => $sesion[2]->value, $sesiones)))->toBe(['presente' => 2, 'ausente' => 1, 'no_dictada' => 5, 'pendiente' => 2])
        ->and(end($sesiones)[1])->toBe(5);
});

it('leaves out of the sessions the classes before a late enrollment', function (): void {
    [, $docente] = PortalDocente::docente();
    [$grupo, [$ana, $beto]] = PortalDocente::grupoConEstudiantes($docente, 'Alva', 'Bravo');
    $beto->update(['matriculado_en' => CarbonImmutable::parse('2027-03-08 10:00', 'America/Lima')]);

    expect(app(AsistenciaDeMatricula::class)($ana->id, $grupo->id)->sesiones)->toHaveCount(16)
        ->and(app(AsistenciaDeMatricula::class)($beto->id, $grupo->id)->sesiones[0]->fecha->toDateString())->toBe('2027-03-08');
});
