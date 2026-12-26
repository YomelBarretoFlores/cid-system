<?php

declare(strict_types=1);

use App\Modules\Academico\Models\Idioma;
use App\Modules\Docencia\Models\Asistencia;
use App\Modules\Docencia\Models\Docente;
use App\Modules\Tablero\Actions\GenerarReporteAdministrativo;
use App\Modules\Tablero\Actions\GenerarReporteDeAsistencia;
use App\Modules\Tablero\Actions\GenerarReporteDeNotas;
use App\Modules\Tablero\Actions\GenerarReporteEstadistico;
use App\Modules\Tablero\Actions\GenerarReporteFinanciero;
use App\Modules\Tablero\Actions\GenerarReporteMensual;
use App\Modules\Tablero\Data\FiltrosDeReporte;
use Tests\Support\ConteoDeConsultas;
use Tests\Support\DatosDelTablero;
use Tests\Support\PortalDocente;

it('does not run more queries when the period has more groups', function (string $reporte): void {
    $periodo = DatosDelTablero::periodo('Marzo 2027', '2027-03-01', '2027-03-31', numero: 3);
    [$idioma, $docente] = [Idioma::factory()->create(), Docente::factory()->create()];
    $agregar = function (string $codigo) use ($periodo, $idioma, $docente): void {
        $grupo = DatosDelTablero::grupo($periodo, $idioma, 1, atributos: ['codigo' => $codigo]);
        PortalDocente::asignar($grupo, $docente);
        $matricula = DatosDelTablero::matricula($grupo);
        Asistencia::query()->create(['clase_id' => DatosDelTablero::clase($grupo, $docente, '2027-03-02', '08:00', '10:00')->id, 'matricula_id' => $matricula->id, 'estado' => 'presente']);
    };
    $generar = fn () => app($reporte)(new FiltrosDeReporte(periodoId: $periodo->id));

    array_map($agregar, ['A', 'B']);
    $conDos = ConteoDeConsultas::de($generar);
    array_map($agregar, ['C', 'D', 'E', 'F']);

    expect(ConteoDeConsultas::de($generar))->toBe($conDos);
})->with([
    'asistencia' => GenerarReporteDeAsistencia::class,
    'notas' => GenerarReporteDeNotas::class,
    'administrativo' => GenerarReporteAdministrativo::class,
    'estadístico' => GenerarReporteEstadistico::class,
    'mensual' => GenerarReporteMensual::class,
    'financiero' => GenerarReporteFinanciero::class,
]);
