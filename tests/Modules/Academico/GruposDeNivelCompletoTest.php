<?php

declare(strict_types=1);

use App\Modules\Academico\Actions\BuscarPeriodoEnCurso;
use App\Modules\Academico\Actions\GuardarCiclo;
use App\Modules\Academico\Actions\GuardarEsquemaDeEvaluacion;
use App\Modules\Academico\Actions\GuardarGrupo;
use App\Modules\Academico\Contracts\CursoDelGrupo;
use App\Modules\Academico\Contracts\DetalleDeGrupos;
use App\Modules\Academico\Contracts\EsquemaDelGrupo;
use App\Modules\Academico\Contracts\OfertaPublica;
use App\Modules\Academico\Data\DatosDeCiclo;
use App\Modules\Academico\Data\DatosDeEsquema;
use App\Modules\Academico\Data\DatosDeGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Academico\Enums\RegimenDeEsquema;
use App\Modules\Academico\Models\Aula;
use App\Modules\Academico\Models\Ciclo;
use App\Modules\Academico\Models\EsquemaEvaluacion;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Idioma;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Academico\Models\Programa;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->periodo = Periodo::factory()->create(['tipo' => 'nivel']);
    $this->aula = Aula::factory()->create(['capacidad' => 30]);
    $this->ingles = Idioma::factory()->create(['nombre' => 'Inglés']);
    $this->ciclos = [];

    foreach ([1 => 'Básico I', 2 => 'Básico II', 3 => 'Intermedio I', 4 => 'Intermedio II', 5 => 'Intermedio III'] as $numero => $nombre) {
        $this->ciclos[$numero] = Ciclo::factory()->for($this->ingles)->create([
            'numero' => $numero, 'nivel' => $numero < 3 ? NivelCurricular::Basico : NivelCurricular::Intermedio, 'nombre' => $nombre, 'horas_lectivas' => 10 * $numero,
        ]);
    }

    $this->posgrado = Programa::query()->where('codigo', 'POSGRADO')->sole();
});

/**
 * @param  array<string, mixed>  $cambios
 */
function grupoDePosgrado(int $ciclo, array $cambios = []): DatosDeGrupo
{
    return new DatosDeGrupo(...[
        'periodoId' => test()->periodo->id, 'cicloId' => test()->ciclos[$ciclo]->id, 'codigo' => 'ING-PG', 'modalidad' => 'presencial', 'esAcelerado' => true,
        'cupoMaximo' => 25, 'cupoMinimo' => 10, 'programaId' => test()->posgrado->id, 'aulaId' => test()->aula->id, ...$cambios,
    ]);
}

it('gives a group of a whole-level program every cycle of the level', function (): void {
    $grupo = app(GuardarGrupo::class)(grupoDePosgrado(3))->refresh();

    expect($grupo)
        ->cubre_nivel->toBeTrue()
        ->es_acelerado->toBeTrue()
        ->ciclo_hasta_id->toBe($this->ciclos[5]->id)
        ->and(app(CursoDelGrupo::class)($grupo->id))
        ->cicloNumeroHasta->toBe(5)
        ->horasLectivas->toBe(120)
        ->horasLectivasHasta->toBe(50)
        ->cubiertos->toBe([
            ['numero' => 3, 'nombre' => 'Intermedio I', 'horas' => 30],
            ['numero' => 4, 'nombre' => 'Intermedio II', 'horas' => 40],
            ['numero' => 5, 'nombre' => 'Intermedio III', 'horas' => 50],
        ])
        ->ciclos()->toBe('Intermedio I a Intermedio III')
        ->etiquetaDelCiclo()->toBe('Ciclos 3 a 5')
        ->and(app(DetalleDeGrupos::class)([$grupo->id])[$grupo->id]->etiquetaDeCiclos())->toBe('Ciclos 3 a 5');
});

it('leaves out the inactive cycles of the level', function (): void {
    $this->ciclos[4]->update(['activo' => false]);

    $grupo = app(GuardarGrupo::class)(grupoDePosgrado(3));

    expect(app(CursoDelGrupo::class)($grupo->id))
        ->horasLectivas->toBe(80)
        ->and(array_column(app(CursoDelGrupo::class)($grupo->id)->cubiertos, 'numero'))->toBe([3, 5]);
});

it('refuses a whole-level group that does not start at the first cycle of the level', function (): void {
    expect(fn (): Grupo => app(GuardarGrupo::class)(grupoDePosgrado(4)))
        ->toThrow(ReglaDeNegocioIncumplida::class, 'Un grupo del programa Posgrado cubre el nivel completo: elige el primer ciclo del nivel, Intermedio I.')
        ->and(Grupo::query()->count())->toBe(0);
});

it('refuses a whole-level group when the level has a single active cycle', function (): void {
    $this->ciclos[2]->update(['activo' => false]);

    expect(fn (): Grupo => app(GuardarGrupo::class)(grupoDePosgrado(1)))
        ->toThrow(ReglaDeNegocioIncumplida::class, 'El nivel Básico de Inglés necesita al menos dos ciclos activos para un grupo de nivel completo.');
});

it('keeps each kind of group in its kind of period', function (): void {
    $mensual = Periodo::factory()->create(['nombre' => 'Enero 2030']);
    $ja = Programa::query()->where('codigo', 'JA')->value('id');

    expect(fn (): Grupo => app(GuardarGrupo::class)(grupoDePosgrado(3, ['periodoId' => $mensual->id])))
        ->toThrow(ReglaDeNegocioIncumplida::class, 'Un grupo del programa Posgrado va en un periodo de nivel completo; Enero 2030 es mensual.')
        ->and(fn (): Grupo => app(GuardarGrupo::class)(grupoDePosgrado(3, ['programaId' => $ja, 'esAcelerado' => false])))
        ->toThrow(ReglaDeNegocioIncumplida::class, 'es de nivel completo y solo admite grupos de un programa de nivel completo.');
});

it('keeps the two-cycle coverage of an accelerated group of another program', function (): void {
    $grupo = app(GuardarGrupo::class)(grupoDePosgrado(3, ['periodoId' => Periodo::factory()->create()->id, 'programaId' => Programa::query()->where('codigo', 'JA')->value('id')]))->refresh();

    expect($grupo)->cubre_nivel->toBeFalse()->ciclo_hasta_id->toBe($this->ciclos[4]->id)
        ->and(app(CursoDelGrupo::class)($grupo->id))->cubiertos->toBeNull()->ciclos()->toBe('Intermedio I y Intermedio II');
});

it('still saves the other data of a whole-level group after a later cycle joins the level', function (): void {
    $grupo = app(GuardarGrupo::class)(grupoDePosgrado(3));
    Ciclo::factory()->for($this->ingles)->create(['numero' => 6, 'nivel' => NivelCurricular::Intermedio]);

    app(GuardarGrupo::class)(grupoDePosgrado(3, ['cupoMaximo' => 20]), $grupo->id);

    expect($grupo->refresh())->cupo_maximo->toBe(20)->ciclo_hasta_id->toBe($this->ciclos[5]->id);
});

it('rejects at the database a whole-level group whose last cycle is of another level', function (): void {
    $grupo = app(GuardarGrupo::class)(grupoDePosgrado(1));

    expect(fn () => DB::table('aca_grupos')->where('id', $grupo->id)->update(['ciclo_hasta_id' => $this->ciclos[5]->id]))
        ->toThrow(QueryException::class, 'aca_grupos: ');
});

it('lets a whole-level period share the month of a monthly one, and not of another of its kind', function (): void {
    $mensual = Periodo::factory()->create(['anio' => 2031, 'numero' => 12]);
    $nivel = Periodo::factory()->create(['anio' => 2031, 'numero' => 12, 'tipo' => 'nivel']);

    expect($nivel->exists)->toBeTrue()
        ->and(fn () => DB::transaction(fn () => Periodo::factory()->create(['anio' => 2031, 'numero' => 12, 'tipo' => $mensual->tipo])))
        ->toThrow(QueryException::class, 'aca_periodos_anio_numero_tipo_unique');
});

it('takes the monthly period as the current one and as the public offer while a whole-level one also runs', function (): void {
    $hoy = CarbonImmutable::today('America/Lima');
    $fechas = ['matricula_inicio' => $hoy->subDays(5), 'matricula_fin' => $hoy->addDays(5), 'fecha_fin' => $hoy->addMonths(3)];
    $mensual = Periodo::factory()->create([...$fechas, 'nombre' => 'Mensual', 'fecha_inicio' => $hoy->subDays(3), 'estado' => EstadoPeriodo::EnCurso]);
    $nivel = Periodo::factory()->create([...$fechas, 'nombre' => 'Trimestre', 'tipo' => 'nivel', 'fecha_inicio' => $hoy->subDay(), 'estado' => EstadoPeriodo::EnCurso]);

    expect(app(BuscarPeriodoEnCurso::class)())->toBe($mensual->id);

    $mensual->update(['estado' => EstadoPeriodo::MatriculaAbierta, 'fecha_inicio' => $hoy->addDays(3)]);
    $nivel->update(['estado' => EstadoPeriodo::MatriculaAbierta]);

    expect(app(OfertaPublica::class)()?->periodo)->toBe('Mensual');
});

it('grades a whole-level group with the scheme of its regime and never with the accelerated one', function (): void {
    $esquema = fn (string $nombre, ?RegimenDeEsquema $regimen): EsquemaEvaluacion => app(GuardarEsquemaDeEvaluacion::class)(new DatosDeEsquema(
        nombre: $nombre, idiomaId: null, nivel: null, notaMaxima: '20', notaMinimaAprobatoria: '15', vigenteDesde: CarbonImmutable::parse('2020-01-01'), vigenteHasta: null,
        componentes: [['codigo' => 'final', 'nombre' => 'Final', 'tipo' => 'ingresada', 'ciclo' => 1]], regimen: $regimen,
    ));
    $esquema('General', null);
    $esquema('Acelerado', RegimenDeEsquema::Acelerado);
    $grupo = app(GuardarGrupo::class)(grupoDePosgrado(3));

    expect(app(EsquemaDelGrupo::class)($grupo->id)?->nombre)->toBe('General');

    $esquema('Posgrado', RegimenDeEsquema::Nivel);

    expect(app(EsquemaDelGrupo::class)($grupo->id)?->nombre)->toBe('Posgrado');
});

it('refuses an accelerated scheme for a whole-level program', function (): void {
    expect(fn (): EsquemaEvaluacion => app(GuardarEsquemaDeEvaluacion::class)(new DatosDeEsquema(
        nombre: 'X', idiomaId: null, nivel: null, notaMaxima: '20', notaMinimaAprobatoria: '15', vigenteDesde: CarbonImmutable::parse('2020-01-01'), vigenteHasta: null,
        componentes: [['codigo' => 'final', 'nombre' => 'Final', 'tipo' => 'ingresada', 'ciclo' => 1]], programaId: $this->posgrado->id, regimen: RegimenDeEsquema::Acelerado,
    )))->toThrow(ReglaDeNegocioIncumplida::class, 'El programa Posgrado no tiene grupos de régimen Acelerado.');
});

it('keeps the number, level and hours of every cycle a group covers', function (int $numero): void {
    app(GuardarGrupo::class)(grupoDePosgrado(3));
    $ciclo = $this->ciclos[$numero];

    expect(fn (): Ciclo => app(GuardarCiclo::class)($this->ingles->id, new DatosDeCiclo($ciclo->numero, $ciclo->nivel, $ciclo->nombre, 99, true), $ciclo->id))
        ->toThrow(ReglaDeNegocioIncumplida::class, "El ciclo {$ciclo->nombre} ya tiene grupos");
})->with(['first' => 3, 'middle' => 4, 'last' => 5]);

it('still lets the plan of a cycle no group covers change', function (): void {
    app(GuardarGrupo::class)(grupoDePosgrado(3));

    expect(app(GuardarCiclo::class)($this->ingles->id, new DatosDeCiclo(2, NivelCurricular::Basico, 'Básico II', 99, true), $this->ciclos[2]->id)->horas_lectivas)->toBe(99);
});

it('still lets an accelerated scheme Posgrado had before be closed', function (): void {
    $this->posgrado->update(['regimen' => 'acelerado']);
    $datos = fn (?CarbonImmutable $hasta): DatosDeEsquema => new DatosDeEsquema(
        nombre: 'Anterior', idiomaId: null, nivel: null, notaMaxima: '20', notaMinimaAprobatoria: '15', vigenteDesde: CarbonImmutable::parse('2020-01-01'), vigenteHasta: $hasta,
        componentes: [['codigo' => 'final', 'nombre' => 'Final', 'tipo' => 'ingresada', 'ciclo' => 1]], programaId: $this->posgrado->id, regimen: RegimenDeEsquema::Acelerado,
    );
    $esquema = app(GuardarEsquemaDeEvaluacion::class)($datos(null));
    $this->posgrado->update(['regimen' => 'nivel']);

    app(GuardarEsquemaDeEvaluacion::class)($datos(CarbonImmutable::parse('2099-12-31')), $esquema->id);

    expect($esquema->refresh()->vigente_hasta?->toDateString())->toBe('2099-12-31');
});
