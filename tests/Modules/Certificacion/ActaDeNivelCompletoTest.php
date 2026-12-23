<?php

declare(strict_types=1);

use App\Modules\Academico\Data\ComponenteDeEvaluacion;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Academico\Models\Ciclo;
use App\Modules\Certificacion\Actions\CerrarActa;
use App\Modules\Certificacion\Actions\EmitirCertificadoDeNivel;
use App\Modules\Certificacion\Actions\GenerarPreActaPdf;
use App\Modules\Certificacion\Contracts\BoletaDeNotas;
use App\Modules\Certificacion\Contracts\NivelesPorCertificar;
use App\Modules\Certificacion\Contracts\RecordDeNotas;
use App\Modules\Certificacion\Data\ActaDelGrupo;
use App\Modules\Certificacion\Data\CicloDelRecord;
use App\Modules\Certificacion\Data\FilaDeLaBoleta;
use App\Modules\Certificacion\Data\NivelPorCertificar;
use App\Modules\Certificacion\Enums\PermisoCertificacion;
use App\Modules\Certificacion\Models\Acta;
use App\Modules\Matricula\Actions\AjustarHabilitacion;
use App\Modules\Matricula\Enums\PermisoMatricula;
use App\Modules\Matricula\Models\Habilitacion;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\ActasFinales;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-03-30 10:00', 'America/Lima'));
    $this->curso = ActasFinales::curso();
    $this->grupo = $this->curso['grupo'];
    $idiomaId = $this->grupo->ciclo->idioma_id;
    $this->ultimo = null;

    foreach ([2 => 'Básico II', 3 => 'Básico III', 4 => 'Básico IV'] as $numero => $nombre) {
        $this->ultimo = Ciclo::factory()->create(['idioma_id' => $idiomaId, 'numero' => $numero, 'nivel' => NivelCurricular::Basico, 'nombre' => $nombre, 'horas_lectivas' => 40]);
    }

    $this->intermedio = Ciclo::factory()->create(['idioma_id' => $idiomaId, 'numero' => 5, 'nivel' => NivelCurricular::Intermedio, 'nombre' => 'Intermedio I']);
    $this->grupo->update(['es_acelerado' => true, 'cubre_nivel' => true, 'ciclo_hasta_id' => $this->ultimo->id]);
    $this->ana = ActasFinales::estudiante($this->grupo, 'Alva');
    $this->beto = ActasFinales::estudiante($this->grupo, 'Bravo');
    [$oral, $parcial, $final] = [$this->curso['oral']->id, $this->curso['parcial']->id, $this->curso['final']->id];
    ActasFinales::preActa($this->ana, [$oral => '15.00', $parcial => '15.00', $final => '15.00']);
    ActasFinales::preActa($this->beto, [$oral => '8.00', $parcial => '8.00', $final => '8.00']);
});

function cerrarActaDeNivel(): Acta
{
    app(CerrarActa::class)(test()->grupo->id, test()->curso['docente']->id, test()->curso['usuario']);

    return Acta::query()->sole();
}

it('freezes in one acta every cycle of the level, which later changes to the plan never rewrite', function (): void {
    $acta = cerrarActaDeNivel();
    $this->ultimo->update(['nombre' => 'Otro nombre', 'activo' => false]);

    expect($acta->refresh())
        ->ciclo_numero->toBe(1)
        ->ciclo_numero_hasta->toBe(4)
        ->horas_lectivas->toBe(180)
        ->ciclos->toEqual([
            ['numero' => 1, 'nombre' => 'Básico I', 'horas' => 60], ['numero' => 2, 'nombre' => 'Básico II', 'horas' => 40],
            ['numero' => 3, 'nombre' => 'Básico III', 'horas' => 40], ['numero' => 4, 'nombre' => 'Básico IV', 'horas' => 40],
        ]);
});

it('records every cycle of the level with the one grade and enables the next level only for who passed', function (): void {
    cerrarActaDeNivel();
    $resumen = fn (int $personaId): array => array_map(
        fn (CicloDelRecord $ciclo): array => [$ciclo->resultado->cicloNumero, $ciclo->resultado->horasLectivas, $ciclo->resultado->promedio, $ciclo->resultado->estadoFinal->value],
        app(RecordDeNotas::class)($personaId)[0]->ciclos,
    );

    expect($resumen($this->ana->persona_id))->toBe([[1, 60, '15.00', 'aprobado'], [2, 40, '15.00', 'aprobado'], [3, 40, '15.00', 'aprobado'], [4, 40, '15.00', 'aprobado']])
        ->and(array_column($resumen($this->beto->persona_id), 3))->toBe(array_fill(0, 4, 'desaprobado'))
        ->and(Habilitacion::query()->get()->map->only(['persona_id', 'ciclo_id'])->all())->toBe([['persona_id' => $this->ana->persona_id, 'ciclo_id' => $this->intermedio->id]]);
});

it('completes the level for its certificate with that single acta', function (): void {
    cerrarActaDeNivel();
    $emisor = User::factory()->create()->givePermissionTo(PermisoCertificacion::Documentos->value);

    expect(app(NivelesPorCertificar::class)($this->ana->persona_id))->toEqual([new NivelPorCertificar('Inglés', NivelCurricular::Basico)])
        ->and(app(NivelesPorCertificar::class)($this->beto->persona_id))->toBe([])
        ->and(app(EmitirCertificadoDeNivel::class)($this->ana->persona_id, 'Inglés', NivelCurricular::Basico, $emisor))
        ->horas_lectivas->toBe(180)
        ->nota_final->toBe('15.00');
});

it('shows one grade per student and the range of cycles in the page, the pre-acta and the acta', function (): void {
    $this->actingAs($this->curso['usuario'])->get(route('filament.docente.pages.grupos.acta', $this->grupo->id))
        ->assertOk()->assertSee('Básico I a Básico IV')->assertDontSee('Promedio ciclo');

    $pdf = app(GenerarPreActaPdf::class)($this->grupo->id);
    $preActa = view($pdf->viewName, $pdf->viewData)->render();
    $acta = cerrarActaDeNivel();
    $actaFinal = view('certificacion::pdf.acta-final', ['acta' => ActaDelGrupo::desde($acta->load('notas')), 'codigo' => 'ACTA-000001'])->render();

    expect($preActa)->toContain('I a IV')->not->toContain('Estado IV')
        ->and($actaFinal)->toContain('I a IV')->not->toContain('Promedio ciclo');
});

it('makes the database refuse a distant second cycle without the frozen list of cycles', function (): void {
    $this->grupo->update(['cubre_nivel' => true]);
    $acta = cerrarActaDeNivel();
    $fila = array_diff_key((array) DB::table('cer_actas')->find($acta->id), ['id' => 0]);

    expect(fn () => DB::table('cer_actas')->insert([...$fila, 'ciclos' => null]))->toThrow(QueryException::class, 'cer_actas_ciclo_hasta_check');
});

it('prints a register of many columns with initials and their meaning, and a short one with full names', function (): void {
    $columnas = fn (int $cuantas): array => array_map(fn (int $i): ComponenteDeEvaluacion => new ComponenteDeEvaluacion($i, "c{$i}", "Escuchar, mes {$i}"), range(1, $cuantas));
    $acta = ActaDelGrupo::desde(cerrarActaDeNivel()->load('notas'));
    $pdf = fn (array $componentes): string => view('certificacion::pdf.acta-final', ['acta' => new ActaDelGrupo(...[...get_object_vars($acta), 'componentes' => $componentes]), 'codigo' => 'ACTA-000001'])->render();

    expect($pdf($columnas(13)))->toContain('<th class="centro">EM1</th>', 'EM1: Escuchar, mes 1;')
        ->and($pdf($columnas(12)))->toContain('<th class="centro">Escuchar, mes 1</th>')->not->toContain('EM1: ');
});

it('lists in the report card every cycle of the level once the acta is closed, and the whole course before', function (): void {
    $boleta = fn (): array => array_map(
        fn (FilaDeLaBoleta $fila): array => [$fila->cicloNombre, $fila->horasLectivas, $fila->promedio],
        app(BoletaDeNotas::class)([$this->ana->id => $this->grupo->id]),
    );

    expect($boleta())->toBe([['Básico I a Básico IV', 180, null]]);

    cerrarActaDeNivel();

    expect($boleta())->toBe([['Básico I', 60, '15.00'], ['Básico II', 40, '15.00'], ['Básico III', 40, '15.00'], ['Básico IV', 40, '15.00']]);
});

it('skips the inactive cycles when it enables the cycle after the level', function (): void {
    $this->grupo->update(['ciclo_hasta_id' => Ciclo::query()->where('nombre', 'Básico III')->value('id')]);
    $this->ultimo->update(['activo' => false]);

    cerrarActaDeNivel();

    expect(Habilitacion::query()->sole()->ciclo_id)->toBe($this->intermedio->id);
});

it('asks to confirm sending back a student to a middle cycle of the level already passed', function (): void {
    cerrarActaDeNivel();
    $gestor = User::factory()->create()->givePermissionTo(PermisoMatricula::valores());

    expect(fn () => app(AjustarHabilitacion::class)($this->ana->persona_id, $this->ultimo->idioma_id, Ciclo::query()->where('nombre', 'Básico III')->value('id'), 'Reubicado tras entrevista', $gestor))
        ->toThrow(ReglaDeNegocioIncumplida::class, 'El estudiante ya aprobó el ciclo 4 (Básico) de Inglés.');
});
