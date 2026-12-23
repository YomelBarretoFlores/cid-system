<?php

declare(strict_types=1);

namespace App\Modules\Academico\Database\Seeders;

use App\Modules\Academico\Actions\GuardarEsquemaDeEvaluacion;
use App\Modules\Academico\Data\DatosDeEsquema;
use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Academico\Enums\RegimenDeEsquema;
use App\Modules\Academico\Enums\TipoDePeriodo;
use App\Modules\Academico\Models\Aula;
use App\Modules\Academico\Models\Ciclo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Idioma;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Academico\Models\Programa;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

// Dates are relative to today in Lima: the previous four months are closed with their final grade sheets, the current one is in progress and the next one is open for enrollment.
final class AcademicoDemoSeeder extends Seeder
{
    private const array ROMANOS = ['I', 'II', 'III', 'IV'];

    private const array MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    private const array IDIOMAS = [['ING', 'Inglés', false], ['POR', 'Portugués', false], ['FRA', 'Francés', false], ['ITA', 'Italiano', false], ['QUE', 'Quechua', true]];

    private const array AULAS = [['A-102', 'Pab. Central'], ['A-103', 'Pab. Central'], ['A-104', 'Pab. Central'], ['A-204', 'Pab. Central'], ['A-301', 'Pab. Central'], ['C-105', 'Pab. Letras']];

    /**
     * Code, language, cycle, classroom and sessions (days, start, end) of each demo group.
     *
     * @var list<array{0: string, 1: string, 2: int, 3: string, 4: list<int>, 5: string, 6: string}>
     */
    private const array GRUPOS_EN_CURSO = [
        ['ING-1-M', 'ING', 1, 'A-204', [1, 3, 5], '07:00', '08:30'],
        ['ING-5-N', 'ING', 5, 'A-301', [1, 3], '18:00', '20:15'],
        ['POR-1-T', 'POR', 1, 'A-102', [2, 4], '16:00', '18:00'],
        ['FRA-1-N', 'FRA', 1, 'A-103', [2, 4], '18:30', '20:30'],
        ['ITA-1-M', 'ITA', 1, 'A-104', [2, 4], '07:00', '08:30'],
        ['QUE-1-S', 'QUE', 1, 'C-105', [6], '14:00', '18:30'],
    ];

    /**
     * @var list<array{0: string, 1: string, 2: int, 3: string, 4: list<int>, 5: string, 6: string}>
     */
    private const array GRUPOS_SIGUIENTES = [
        ['ING-1-M', 'ING', 1, 'A-204', [1, 3, 5], '07:00', '08:30'],
        ['ING-2-M', 'ING', 2, 'A-301', [1, 3, 5], '07:00', '08:30'],
    ];

    /**
     * @var list<array{0: string, 1: string, 2: int, 3: string, 4: list<int>, 5: string, 6: string}>
     */
    private const array GRUPOS_DE_POSGRADO = [
        ['POR-PG-N', 'POR', 1, 'A-102', [1, 2, 3, 4, 5], '19:00', '22:00'],
    ];

    /**
     * @var list<array{0: string, 1: string, 2: int, 3: string, 4: list<int>, 5: string, 6: string}>
     */
    private const array GRUPOS_ANTERIORES = [
        ['ING-1-M', 'ING', 1, 'A-204', [1, 3, 5], '07:00', '08:30'],
        ['POR-1-T', 'POR', 1, 'A-102', [2, 4], '16:00', '18:00'],
        ['QUE-1-S', 'QUE', 1, 'C-105', [6], '14:00', '18:30'],
    ];

    /**
     * One English cohort that took cycles I to IV in the four previous months, so the demo can issue a level certificate.
     *
     * @var list<array{0: string, 1: string, 2: int, 3: string, 4: list<int>, 5: string, 6: string}>
     */
    private const array COHORTE = [
        ['ING-1-A', 'ING', 1, 'A-103', [1, 3, 5], '09:00', '10:30'],
        ['ING-2-A', 'ING', 2, 'A-103', [1, 3, 5], '09:00', '10:30'],
        ['ING-3-A', 'ING', 3, 'A-103', [1, 3, 5], '09:00', '10:30'],
        ['ING-4-A', 'ING', 4, 'A-103', [1, 3, 5], '09:00', '10:30'],
    ];

    /**
     * Groups outside Jóvenes y Adultos; a Posgrado group covers the whole level in three months.
     *
     * @var array<string, string>
     */
    private const array PROGRAMAS = ['ING-2-M' => 'NINOS', 'POR-PG-N' => 'POSGRADO'];

    public function run(): void
    {
        $idiomas = [];
        foreach (self::IDIOMAS as [$codigo, $nombre, $esLenguaNativa]) {
            $idiomas[$codigo] = $this->idiomaConCiclos($codigo, $nombre, $esLenguaNativa);
        }

        $aulas = collect(self::AULAS)->mapWithKeys(fn (array $aula): array => [
            $aula[0] => Aula::query()->create(['codigo' => $aula[0], 'nombre' => $aula[1], 'ubicacion' => $aula[1], 'capacidad' => 30])->id,
        ])->all();

        $hoy = CarbonImmutable::today('America/Lima');
        $actual = $this->periodo($hoy->startOfMonth(), $hoy->startOfMonth()->subDays(14), EstadoPeriodo::EnCurso);
        $siguiente = $this->periodo($hoy->startOfMonth()->addMonth(), min($hoy, $hoy->startOfMonth()->addMonth()->subDays(10)), EstadoPeriodo::MatriculaAbierta, conMatriculaExtemporanea: true);

        $trimestre = $this->periodo($hoy->startOfMonth()->addMonth(), min($hoy, $hoy->startOfMonth()->addMonth()->subDays(10)), EstadoPeriodo::MatriculaAbierta, tipo: TipoDePeriodo::Nivel);

        $anterior = $this->periodo($hoy->startOfMonth()->subMonth(), $hoy->startOfMonth()->subMonth()->subDays(14), EstadoPeriodo::Cerrado);

        $this->grupos($actual, self::GRUPOS_EN_CURSO, $idiomas, $aulas);
        $this->grupos($siguiente, self::GRUPOS_SIGUIENTES, $idiomas, $aulas);
        $this->grupos($trimestre, self::GRUPOS_DE_POSGRADO, $idiomas, $aulas);
        // Created last so the first demo groups stay those of the current period.
        $this->grupos($anterior, self::GRUPOS_ANTERIORES, $idiomas, $aulas, EstadoGrupo::Cerrado);

        foreach ([4, 3, 2] as $posicion => $mesesAtras) {
            $inicio = $hoy->startOfMonth()->subMonths($mesesAtras);
            $this->grupos($this->periodo($inicio, $inicio->subDays(14), EstadoPeriodo::Cerrado), [self::COHORTE[$posicion]], $idiomas, $aulas, EstadoGrupo::Cerrado);
        }

        $this->grupos($anterior, [self::COHORTE[3]], $idiomas, $aulas, EstadoGrupo::Cerrado);

        app(GuardarEsquemaDeEvaluacion::class)(new DatosDeEsquema(
            nombre: 'Esquema general (demo)', idiomaId: null, nivel: null, notaMaxima: '20', notaMinimaAprobatoria: '11',
            vigenteDesde: $hoy->subMonths(6)->startOfYear(), vigenteHasta: null,
            componentes: [
                ['codigo' => 'auditiva', 'nombre' => 'Comprensión auditiva', 'tipo' => 'ingresada'],
                ['codigo' => 'oral', 'nombre' => 'Expresión oral', 'tipo' => 'ingresada'],
                ['codigo' => 'lectora', 'nombre' => 'Comprensión lectora', 'tipo' => 'ingresada'],
                ['codigo' => 'escrita', 'nombre' => 'Expresión escrita', 'tipo' => 'ingresada'],
                ['codigo' => 'parcial', 'nombre' => 'Examen parcial', 'tipo' => 'ingresada'],
                ['codigo' => 'final', 'nombre' => 'Examen final', 'tipo' => 'ingresada'],
                ['codigo' => 'promedio_habilidades', 'nombre' => 'Promedio de habilidades', 'tipo' => 'calculada', 'calculo' => 'promedio',
                    'fuentes' => [['codigo' => 'auditiva'], ['codigo' => 'oral'], ['codigo' => 'lectora'], ['codigo' => 'escrita']]],
                ['codigo' => 'promedio_examenes', 'nombre' => 'Promedio de exámenes', 'tipo' => 'calculada', 'calculo' => 'promedio',
                    'fuentes' => [['codigo' => 'parcial'], ['codigo' => 'final']]],
                ['codigo' => 'nota_final', 'nombre' => 'Nota final', 'tipo' => 'calculada', 'calculo' => 'promedio', 'redondeo' => 'entero', 'ciclo' => 1,
                    'fuentes' => [['codigo' => 'promedio_habilidades'], ['codigo' => 'promedio_examenes']]],
            ],
        ));

        app(GuardarEsquemaDeEvaluacion::class)(new DatosDeEsquema(
            nombre: 'Acelerado: una nota por ciclo (demo)', idiomaId: null, nivel: null, notaMaxima: '20', notaMinimaAprobatoria: '11',
            vigenteDesde: $hoy->subMonths(6)->startOfYear(), vigenteHasta: null,
            componentes: [
                ['codigo' => 'habilidades_1', 'nombre' => 'Habilidades (1.ª quincena)', 'tipo' => 'ingresada'],
                ['codigo' => 'examen_1', 'nombre' => 'Examen (1.ª quincena)', 'tipo' => 'ingresada'],
                ['codigo' => 'habilidades_2', 'nombre' => 'Habilidades (2.ª quincena)', 'tipo' => 'ingresada'],
                ['codigo' => 'examen_2', 'nombre' => 'Examen (2.ª quincena)', 'tipo' => 'ingresada'],
                ['codigo' => 'nota_ciclo_1', 'nombre' => 'Nota del primer ciclo', 'tipo' => 'calculada', 'calculo' => 'promedio', 'redondeo' => 'entero', 'ciclo' => 1,
                    'fuentes' => [['codigo' => 'habilidades_1'], ['codigo' => 'examen_1']]],
                ['codigo' => 'nota_ciclo_2', 'nombre' => 'Nota del segundo ciclo', 'tipo' => 'calculada', 'calculo' => 'promedio', 'redondeo' => 'entero', 'ciclo' => 2,
                    'fuentes' => [['codigo' => 'habilidades_2'], ['codigo' => 'examen_2']]],
            ], regimen: RegimenDeEsquema::Acelerado,
        ));

        app(GuardarEsquemaDeEvaluacion::class)(new DatosDeEsquema(
            nombre: 'Posgrado: nivel en tres meses (demo)', idiomaId: null, nivel: null, notaMaxima: '20', notaMinimaAprobatoria: '15',
            vigenteDesde: $hoy->subMonths(6)->startOfYear(), vigenteHasta: null, componentes: $this->columnasDePosgrado(), regimen: RegimenDeEsquema::Nivel,
        ));
    }

    /**
     * The columns of the CILN register: each month averages four skills with an exam, and the level grade averages the three months.
     *
     * @return list<array{codigo: string, nombre: string, tipo: string, calculo?: string|null, redondeo?: string|null, fuentes?: list<array{codigo: string, peso?: mixed}>, ciclo?: mixed}>
     */
    private function columnasDePosgrado(): array
    {
        $columnas = [];
        $promedio = fn (string $codigo, string $nombre, array $fuentes): array => [
            'codigo' => $codigo, 'nombre' => $nombre, 'tipo' => 'calculada', 'calculo' => 'promedio', 'redondeo' => 'entero',
            'fuentes' => array_values(array_map(fn (string $fuente): array => ['codigo' => $fuente], $fuentes)),
        ];

        foreach ([1, 2, 3] as $mes) {
            foreach (['escuchar' => 'Escuchar', 'hablar' => 'Hablar', 'escribir' => 'Escribir', 'leer' => 'Leer'] as $codigo => $nombre) {
                $columnas[] = ['codigo' => "{$codigo}_{$mes}", 'nombre' => "{$nombre}, mes {$mes}", 'tipo' => 'ingresada'];
            }

            $columnas[] = $promedio("habilidades_{$mes}", "Promedio de habilidades, mes {$mes}", ["escuchar_{$mes}", "hablar_{$mes}", "escribir_{$mes}", "leer_{$mes}"]);
            $columnas[] = ['codigo' => "examen_{$mes}", 'nombre' => "Examen, mes {$mes}", 'tipo' => 'ingresada'];
            $columnas[] = $promedio("mes_{$mes}", "Promedio mensual, mes {$mes}", ["habilidades_{$mes}", "examen_{$mes}"]);
        }

        return [...$columnas, [...$promedio('nota_nivel', 'Promedio final', ['mes_1', 'mes_2', 'mes_3']), 'ciclo' => 1]];
    }

    private function idiomaConCiclos(string $codigo, string $nombre, bool $esLenguaNativa): Idioma
    {
        $idioma = Idioma::query()->create(['codigo' => $codigo, 'nombre' => $nombre, 'es_lengua_nativa' => $esLenguaNativa]);

        foreach (NivelCurricular::cases() as $posicionNivel => $nivel) {
            foreach (self::ROMANOS as $posicion => $romano) {
                $idioma->ciclos()->create([
                    'numero' => $posicionNivel * 4 + $posicion + 1,
                    'nivel' => $nivel,
                    'nombre' => "{$nivel->etiqueta()} {$romano}",
                    'horas_lectivas' => 60,
                ]);
            }
        }

        return $idioma;
    }

    private function periodo(CarbonImmutable $inicio, CarbonImmutable $aperturaDeMatricula, EstadoPeriodo $estado, bool $conMatriculaExtemporanea = false, TipoDePeriodo $tipo = TipoDePeriodo::Mensual): Periodo
    {
        $ultimoMes = $tipo === TipoDePeriodo::Nivel ? $inicio->addMonths(2) : $inicio;
        $nombre = self::MESES[$inicio->month - 1].' '.$inicio->year;

        return Periodo::query()->create([
            'anio' => $inicio->year, 'numero' => $inicio->month, 'nombre' => $tipo === TipoDePeriodo::Nivel ? "Posgrado: {$nombre} a ".self::MESES[$ultimoMes->month - 1].' '.$ultimoMes->year : $nombre, 'tipo' => $tipo,
            'fecha_inicio' => $inicio->toDateString(), 'fecha_fin' => $ultimoMes->endOfMonth()->toDateString(),
            'matricula_inicio' => $aperturaDeMatricula->toDateString(), 'matricula_fin' => $inicio->addDays(4)->toDateString(),
            'matricula_extemporanea_fin' => $conMatriculaExtemporanea ? $inicio->addDays(9)->toDateString() : null,
            ...$this->calendarioDeActas($ultimoMes->endOfMonth()->startOfDay()),
            'estado' => $estado,
        ]);
    }

    /**
     * Final grade sheets are validated from five days before the end of classes to five days after; the previous month's
     * calendar stays open until today so its demo actas can be closed through the real Action.
     *
     * @return array{actas_inicio: string, actas_fin: string}
     */
    private function calendarioDeActas(CarbonImmutable $fin): array
    {
        return ['actas_inicio' => $fin->subDays(5)->toDateString(), 'actas_fin' => max($fin->addDays(5), CarbonImmutable::today('America/Lima'))->toDateString()];
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: string, 4: list<int>, 5: string, 6: string}>  $grupos
     * @param  array<string, Idioma>  $idiomas
     * @param  array<string, int>  $aulas
     */
    private function grupos(Periodo $periodo, array $grupos, array $idiomas, array $aulas, EstadoGrupo $estado = EstadoGrupo::Abierto): void
    {
        foreach ($grupos as [$codigo, $idioma, $ciclo, $aula, $dias, $inicio, $fin]) {
            $programa = Programa::query()->where('codigo', self::PROGRAMAS[$codigo] ?? 'JA')->firstOrFail();
            $cubreNivel = $programa->regimen->cubreNivel();
            $primero = Ciclo::query()->where(['idioma_id' => $idiomas[$idioma]->id, 'numero' => $ciclo])->sole();
            $grupo = Grupo::query()->create([
                'programa_id' => $programa->id, 'es_acelerado' => $cubreNivel, 'cubre_nivel' => $cubreNivel,
                'periodo_id' => $periodo->id, 'ciclo_id' => $primero->id,
                'ciclo_hasta_id' => $cubreNivel ? Ciclo::query()->activosDelNivel($primero)->reorder()->orderByDesc('numero')->value('id') : null,
                'aula_id' => $aulas[$aula], 'codigo' => $codigo, 'modalidad' => 'presencial',
                'cupo_maximo' => 25, 'cupo_minimo' => 5, 'estado' => $estado,
            ]);
            $grupo->horarios()->createMany(array_map(fn (int $dia): array => ['dia_semana' => $dia, 'hora_inicio' => $inicio, 'hora_fin' => $fin], $dias));
        }
    }
}
