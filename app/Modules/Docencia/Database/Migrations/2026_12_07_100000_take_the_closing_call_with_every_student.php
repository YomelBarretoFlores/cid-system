<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The closing call lists every student (a late arrival turns present), the first call may be missing, and a registro posterior may complete a class that only had the first call.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE doc_asistencias DROP CONSTRAINT doc_asistencias_cierre_de_presentes_check');
        DB::statement('ALTER TABLE doc_asistencias ALTER COLUMN estado DROP NOT NULL');
        DB::statement('ALTER TABLE doc_asistencias ADD CONSTRAINT doc_asistencias_algun_llamado_check CHECK (estado IS NOT NULL OR estado_cierre IS NOT NULL)');
        DB::statement("COMMENT ON COLUMN doc_asistencias.estado IS 'Asistencia en el llamado de inicio; vacío si la clase solo tuvo llamado de cierre.'");
        DB::statement("COMMENT ON COLUMN doc_asistencias.estado_cierre IS 'Asistencia en el llamado de cierre, que vale sobre la del inicio; también guarda lo marcado al completar la clase con un registro posterior.'");

        DB::statement('ALTER TABLE doc_clases_dictadas DROP CONSTRAINT doc_clases_dictadas_cierre_tras_inicio_check');
        DB::statement('ALTER TABLE doc_clases_dictadas DROP CONSTRAINT doc_clases_dictadas_posterior_sin_llamados_check');
        DB::statement('ALTER TABLE doc_clases_dictadas ADD CONSTRAINT doc_clases_dictadas_posterior_sin_cierre_check CHECK (NOT registro_posterior OR llamado_cierre_en IS NULL)');
        DB::statement("COMMENT ON COLUMN doc_clases_dictadas.registro_posterior IS 'Indica si la clase se registró o completó después de dictada, con un solo llamado y sin confirmación del delegado.'");
    }

    // Fails while rows break the old rules (an attendance without the first call, a class with only the closing call, a completed class), rather than inventing data.
    public function down(): void
    {
        DB::statement("COMMENT ON COLUMN doc_clases_dictadas.registro_posterior IS 'Indica si la clase se registró después de dictada, sin llamados en vivo.'");
        DB::statement('ALTER TABLE doc_clases_dictadas DROP CONSTRAINT doc_clases_dictadas_posterior_sin_cierre_check');
        DB::statement('ALTER TABLE doc_clases_dictadas ADD CONSTRAINT doc_clases_dictadas_posterior_sin_llamados_check CHECK (NOT registro_posterior OR (llamado_inicio_en IS NULL AND llamado_cierre_en IS NULL))');
        DB::statement('ALTER TABLE doc_clases_dictadas ADD CONSTRAINT doc_clases_dictadas_cierre_tras_inicio_check CHECK (llamado_cierre_en IS NULL OR llamado_inicio_en IS NOT NULL)');

        DB::statement("COMMENT ON COLUMN doc_asistencias.estado_cierre IS 'Asistencia en el llamado de cierre; solo para quienes estuvieron presentes al inicio.'");
        DB::statement("COMMENT ON COLUMN doc_asistencias.estado IS 'Asistencia en el llamado de inicio.'");
        DB::statement('ALTER TABLE doc_asistencias DROP CONSTRAINT doc_asistencias_algun_llamado_check');
        DB::statement('ALTER TABLE doc_asistencias ALTER COLUMN estado SET NOT NULL');
        DB::statement("ALTER TABLE doc_asistencias ADD CONSTRAINT doc_asistencias_cierre_de_presentes_check CHECK (estado_cierre IS NULL OR estado <> 'falta')");
    }
};
