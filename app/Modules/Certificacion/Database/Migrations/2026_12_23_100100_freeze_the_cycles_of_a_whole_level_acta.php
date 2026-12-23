<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE cer_actas
                ADD COLUMN ciclos jsonb,
                DROP CONSTRAINT cer_actas_ciclo_hasta_check,
                ADD CONSTRAINT cer_actas_ciclo_hasta_check CHECK (
                    (ciclo_numero_hasta IS NULL AND ciclo_nombre_hasta IS NULL AND horas_lectivas_hasta IS NULL AND ciclos IS NULL)
                    OR (ciclo_nombre_hasta IS NOT NULL AND horas_lectivas_hasta > 0 AND horas_lectivas_hasta < horas_lectivas
                        AND CASE WHEN ciclos IS NULL THEN ciclo_numero_hasta = ciclo_numero + 1
                            ELSE ciclo_numero_hasta > ciclo_numero AND jsonb_typeof(ciclos) = 'array' AND jsonb_array_length(ciclos) >= 2 END)
                );
            COMMENT ON COLUMN cer_actas.ciclos IS 'Ciclos (número, nombre y horas) que cubre el acta de un grupo de nivel completo, fijados al cerrarla; vacío en las demás.';
            COMMENT ON COLUMN cer_actas.ciclo_numero_hasta IS 'Número del último ciclo que cubre el acta: el segundo en un grupo acelerado, el último del nivel en uno de nivel completo; vacío en un grupo regular.';
            SQL);
    }

    // Fails while a whole-level acta exists: the earlier structure cannot represent it.
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE cer_actas ADD CONSTRAINT cer_actas_sin_nivel_check CHECK (ciclos IS NULL);
            ALTER TABLE cer_actas
                DROP CONSTRAINT cer_actas_sin_nivel_check,
                DROP CONSTRAINT cer_actas_ciclo_hasta_check,
                DROP COLUMN ciclos,
                ADD CONSTRAINT cer_actas_ciclo_hasta_check CHECK (
                    (ciclo_numero_hasta IS NULL AND ciclo_nombre_hasta IS NULL AND horas_lectivas_hasta IS NULL)
                    OR (ciclo_numero_hasta = ciclo_numero + 1 AND ciclo_nombre_hasta IS NOT NULL AND horas_lectivas_hasta > 0 AND horas_lectivas_hasta < horas_lectivas)
                );
            COMMENT ON COLUMN cer_actas.ciclo_numero_hasta IS 'Número del segundo ciclo cuando el acta es de un grupo acelerado; vacío en un grupo regular.';
            SQL);
    }
};
