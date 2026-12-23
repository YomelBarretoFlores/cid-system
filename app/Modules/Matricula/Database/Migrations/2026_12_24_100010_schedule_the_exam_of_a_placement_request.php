<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mat_solicitudes_clasificacion', function (Blueprint $table): void {
            $table->timestampTz('examen_en')->nullable();
            $table->foreignId('examen_docente_id')->nullable()->constrained('doc_docentes')->restrictOnDelete();
            $table->string('examen_docente', 200)->nullable();
            $table->string('examen_registro', 40)->nullable();
            $table->index('examen_docente_id');
            $table->index('examen_en');
        });
        DB::unprepared(<<<'SQL'
            ALTER TABLE mat_solicitudes_clasificacion ADD CONSTRAINT mat_examen_programado_check CHECK (
                (examen_en IS NULL) = (examen_docente_id IS NULL) AND (examen_en IS NULL) = (examen_docente IS NULL) AND (examen_registro IS NULL OR examen_en IS NOT NULL)
            );
            COMMENT ON COLUMN mat_solicitudes_clasificacion.examen_en IS 'Día y hora programados para el examen; vacío si no se programó.';
            COMMENT ON COLUMN mat_solicitudes_clasificacion.examen_docente_id IS 'Docente que toma el examen. Referencia a doc_docentes.';
            COMMENT ON COLUMN mat_solicitudes_clasificacion.examen_docente IS 'Nombre del docente al programar el examen.';
            COMMENT ON COLUMN mat_solicitudes_clasificacion.examen_registro IS 'Número de registro o informe con que el centro archiva el examen.';
            SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE mat_solicitudes_clasificacion DROP CONSTRAINT IF EXISTS mat_examen_programado_check');
        Schema::table('mat_solicitudes_clasificacion', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('examen_docente_id');
            $table->dropColumn(['examen_en', 'examen_docente', 'examen_registro']);
        });
    }
};
