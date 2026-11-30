<?php

declare(strict_types=1);

use App\Modules\Docencia\Models\Asistencia;
use App\Modules\Docencia\Models\ClaseDictada;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\PortalDocente;

it('refuses to roll back while an attendance has only the closing call, and keeps the new schema', function (): void {
    $migracion = require base_path('app/Modules/Docencia/Database/Migrations/2026_12_07_100000_take_the_closing_call_with_every_student.php');
    [$usuario, $docente] = PortalDocente::docente();
    [$grupo, [$ana]] = PortalDocente::grupoConEstudiantes($docente, 'Quispe');
    $clase = PortalDocente::dictarSoloCierre($grupo, $docente, $usuario, [$ana->id => 'presente']);
    ClaseDictada::query()->whereKey($clase->id)->update(['llamado_inicio_en' => $clase->llamado_cierre_en]);
    expect(Asistencia::query()->where('clase_id', $clase->id)->sole()->estado)->toBeNull();
    DB::statement('SET CONSTRAINTS ALL IMMEDIATE');

    DB::statement('SAVEPOINT antes_del_down');

    try {
        $migracion->down();
        $fallo = null;
    } catch (QueryException $excepcion) {
        $fallo = $excepcion;
    }

    DB::statement('ROLLBACK TO SAVEPOINT antes_del_down');

    expect($fallo)->toBeInstanceOf(QueryException::class)->and($fallo->getMessage())->toContain('column "estado" of relation "doc_asistencias" contains null values')
        ->and(DB::selectOne("SELECT count(*) AS total FROM pg_constraint WHERE conname = 'doc_asistencias_algun_llamado_check'")->total)->toBe(1);
});
