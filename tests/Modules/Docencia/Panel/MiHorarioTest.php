<?php

declare(strict_types=1);

use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Academico\Models\Aula;
use App\Modules\Academico\Models\Ciclo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Horario;
use App\Modules\Academico\Models\Idioma;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Docencia\Models\Docente;
use App\Shared\Auth\Models\User;
use Tests\Support\PortalDocente;

beforeEach(function (): void {
    [$this->usuario, $this->docente] = PortalDocente::docente();
    $this->ciclo = Ciclo::factory()->for(Idioma::factory()->create(['nombre' => 'Inglés']))->create(['numero' => 1, 'nivel' => NivelCurricular::Basico]);
    $this->periodo = Periodo::factory()->create(['nombre' => 'Marzo 2027', 'fecha_inicio' => '2027-03-01', 'fecha_fin' => '2027-03-31', 'matricula_inicio' => '2027-02-15', 'matricula_fin' => '2027-02-28']);
});

function grupoDeMiHorario(string $codigo, array $cambios = []): Grupo
{
    return Grupo::factory()->create(['codigo' => $codigo, 'ciclo_id' => test()->ciclo->id, 'periodo_id' => test()->periodo->id, ...$cambios]);
}

it('shows the week of the groups in charge, numbered, with their room and hours, per period', function (): void {
    $manana = grupoDeMiHorario('ING-01-A', ['aula_id' => Aula::factory()->create(['codigo' => 'A-101'])->id]);
    Horario::factory()->for($manana)->create(['dia_semana' => 1, 'hora_inicio' => '07:00', 'hora_fin' => '08:30']);
    Horario::factory()->for($manana)->create(['dia_semana' => 3, 'hora_inicio' => '07:00', 'hora_fin' => '08:30']);
    $noche = grupoDeMiHorario('ING-01-B');
    Horario::factory()->for($noche)->create(['dia_semana' => 2, 'hora_inicio' => '18:00', 'hora_fin' => '20:00']);
    PortalDocente::asignar($manana, $this->docente);
    PortalDocente::asignar($noche, $this->docente);
    PortalDocente::asignar(grupoDeMiHorario('ING-01-AJENO'), Docente::factory()->create());
    PortalDocente::asignar(grupoDeMiHorario('ING-01-FINALIZADO', ['estado' => EstadoGrupo::Finalizado]), $this->docente);

    $this->actingAs($this->usuario)
        ->get(route('filament.docente.pages.mi-horario'))
        ->assertOk()
        ->assertSeeInOrder([
            'Mi horario', 'Marzo 2027 (01/03/2027 al 31/03/2027)',
            '[01]', 'ING-01-A', 'Inglés · Ciclo 1 (Básico)', 'A-101', 'Lun · Mié, 07:00–08:30',
            '[02]', 'ING-01-B', 'Sin aula', 'Mar, 18:00–20:00',
            'LUNES', 'MARTES', 'MIÉRCOLES',
            '07:00 - 07:30', '[01] [A-101]', '18:00 - 18:30', '[02] [Sin aula]',
        ])
        ->assertDontSee('ING-01-AJENO')
        ->assertDontSee('ING-01-FINALIZADO');
});

it('tells a teacher without groups that there is no schedule yet', function (): void {
    $this->actingAs($this->usuario)
        ->get(route('filament.docente.pages.mi-horario'))
        ->assertOk()
        ->assertSee('No tienes grupos a cargo en este momento.');
});

it('keeps the schedule page to teachers', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('filament.docente.pages.mi-horario'))
        ->assertForbidden();
});
