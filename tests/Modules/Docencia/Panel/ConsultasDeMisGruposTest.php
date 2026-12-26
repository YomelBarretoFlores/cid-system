<?php

declare(strict_types=1);

use App\Modules\Academico\Contracts\EsquemaDelGrupo;
use App\Modules\Academico\Contracts\EsquemasDeGrupos;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Academico\Enums\RegimenDeEsquema;
use App\Modules\Academico\Models\ComponenteEvaluacion;
use App\Modules\Academico\Models\EsquemaEvaluacion;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Idioma;
use App\Modules\Docencia\Actions\ResumirMisGrupos;
use App\Modules\Docencia\Data\ResumenDeMiGrupo;
use App\Modules\Docencia\Models\NotaParcial;
use Tests\Support\ConteoDeConsultas;
use Tests\Support\DatosDelTablero;
use Tests\Support\PortalDocente;

it('does not run more queries for a teacher with more groups', function (): void {
    [, $docente] = PortalDocente::docente();
    $idioma = Idioma::factory()->create();
    $agregar = function (int $mes) use ($docente, $idioma): void {
        $grupo = DatosDelTablero::grupo(DatosDelTablero::periodo("Mes {$mes}", "2027-0{$mes}-01", "2027-0{$mes}-28", numero: $mes), $idioma, 1, atributos: ['codigo' => "G-{$mes}"]);
        PortalDocente::asignar($grupo, $docente);
        DatosDelTablero::matricula($grupo);
    };
    EsquemaEvaluacion::factory()->create(['idioma_id' => null, 'nivel' => null, 'vigente_desde' => '2026-01-01']);

    array_map($agregar, [1, 2]);
    $conDos = ConteoDeConsultas::de(fn () => app(ResumirMisGrupos::class)($docente->id));
    array_map($agregar, [3, 4, 5, 6]);

    expect(ConteoDeConsultas::de(fn () => app(ResumirMisGrupos::class)($docente->id)))->toBe($conDos)
        ->and(app(ResumirMisGrupos::class)($docente->id))->toHaveCount(6);
});

it('counts only the grades of active students in each group', function (): void {
    [$usuario, $docente] = PortalDocente::docente();
    $esquema = EsquemaEvaluacion::factory()->create(['idioma_id' => null, 'nivel' => null, 'vigente_desde' => '2026-01-01']);
    [$primero, $segundo] = array_map(fn (int $n): ComponenteEvaluacion => ComponenteEvaluacion::factory()->create(['esquema_id' => $esquema->id, 'codigo' => "nota_{$n}", 'orden' => $n + 10]), [1, 2]);
    $grupo = DatosDelTablero::grupo(DatosDelTablero::periodo('Marzo', '2027-03-01', '2027-03-31', numero: 3), Idioma::factory()->create(), 1);
    PortalDocente::asignar($grupo, $docente);
    [$activa, $retirada] = [DatosDelTablero::matricula($grupo), DatosDelTablero::matricula($grupo, retirada: true)];
    foreach ([[$activa, $primero, '15'], [$activa, $segundo, null], [$retirada, $primero, '12']] as [$matricula, $componente, $nota]) {
        NotaParcial::query()->create(['grupo_id' => $grupo->id, 'matricula_id' => $matricula->id, 'componente_id' => $componente->id, 'nota' => $nota, 'registrado_por' => $usuario->id]);
    }

    $resumen = app(ResumirMisGrupos::class)($docente->id)[0];

    expect($resumen)->toBeInstanceOf(ResumenDeMiGrupo::class)
        ->and($resumen->notasRegistradas)->toBe(1)
        ->and($resumen->notasEsperadas)->toBe(count(app(EsquemaDelGrupo::class)($grupo->id)->ingresadas()));
});

it('finds for many groups the same scheme as for each one', function (): void {
    [$ingles, $frances] = Idioma::factory()->count(2)->create()->all();
    $periodos = [DatosDelTablero::periodo('Enero', '2027-01-01', '2027-01-31', numero: 1), DatosDelTablero::periodo('Junio', '2027-06-01', '2027-06-30', numero: 6)];
    $grupos = collect($periodos)->flatMap(fn ($periodo): array => [
        DatosDelTablero::grupo($periodo, $ingles, 1, atributos: ['codigo' => 'A']),
        DatosDelTablero::grupo($periodo, $ingles, 5, NivelCurricular::Intermedio, ['codigo' => 'B']),
        DatosDelTablero::grupo($periodo, $frances, 1, atributos: ['codigo' => 'C']),
    ]);
    foreach ([
        ['idioma_id' => null, 'nivel' => null, 'vigente_desde' => '2027-05-01'],
        ['idioma_id' => $ingles->id, 'nivel' => null, 'vigente_desde' => '2026-01-01', 'vigente_hasta' => '2027-03-01'],
        ['idioma_id' => $ingles->id, 'nivel' => NivelCurricular::Intermedio, 'vigente_desde' => '2026-01-01'],
        ['idioma_id' => null, 'nivel' => null, 'regimen' => RegimenDeEsquema::Regular, 'vigente_desde' => '2027-06-01'],
        ['idioma_id' => null, 'nivel' => null, 'regimen' => RegimenDeEsquema::Acelerado, 'vigente_desde' => '2026-01-01'],
        ['idioma_id' => null, 'nivel' => null, 'programa_id' => $grupos[2]->programa_id, 'vigente_desde' => '2027-06-01'],
    ] as $atributos) {
        EsquemaEvaluacion::factory()->create($atributos);
    }
    $uno = fn (Grupo $grupo): ?int => app(EsquemaDelGrupo::class)($grupo->id)?->esquemaId;
    $juntos = app(EsquemasDeGrupos::class)($grupos->pluck('id')->all());

    expect($grupos->map(fn (Grupo $grupo): ?int => ($juntos[$grupo->id] ?? null)?->esquemaId)->all())->toBe($grupos->map($uno)->all())
        ->and($grupos->map($uno)->unique()->count())->toBeGreaterThan(3)
        ->and($grupos->map($uno)->all())->toContain(null);
});
