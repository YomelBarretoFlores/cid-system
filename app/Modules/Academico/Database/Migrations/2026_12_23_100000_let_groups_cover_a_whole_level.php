<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Posgrado studies a whole level in one three-month group with a single acta, in its own kind of period beside the monthly ones.
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE aca_programas
                DROP CONSTRAINT aca_programas_regimen_valido_check,
                ADD CONSTRAINT aca_programas_regimen_valido_check CHECK (regimen IN ('regular', 'acelerado', 'ambos', 'nivel'));
            UPDATE aca_programas SET regimen = 'nivel', updated_at = now() WHERE codigo = 'POSGRADO' AND regimen = 'acelerado';

            ALTER TABLE aca_esquemas_evaluacion
                DROP CONSTRAINT aca_esquemas_evaluacion_regimen_conocido_check,
                ADD CONSTRAINT aca_esquemas_evaluacion_regimen_conocido_check CHECK (regimen IN ('regular', 'acelerado', 'nivel'));

            ALTER TABLE aca_periodos
                ADD COLUMN tipo varchar(10) NOT NULL DEFAULT 'mensual',
                ADD CONSTRAINT aca_periodos_tipo_conocido_check CHECK (tipo IN ('mensual', 'nivel')),
                DROP CONSTRAINT aca_periodos_anio_numero_unique,
                ADD CONSTRAINT aca_periodos_anio_numero_tipo_unique UNIQUE (anio, numero, tipo);

            ALTER TABLE aca_grupos
                ADD COLUMN cubre_nivel boolean NOT NULL DEFAULT false,
                ADD CONSTRAINT aca_grupos_cubre_nivel_check CHECK (NOT cubre_nivel OR es_acelerado);

            CREATE OR REPLACE FUNCTION aca_controlar_ciclo_hasta() RETURNS trigger
            LANGUAGE plpgsql
            SET search_path = pg_catalog, public, pg_temp
            AS $$
            BEGIN
                IF NEW.ciclo_hasta_id IS NOT NULL AND NOT EXISTS (
                    SELECT 1 FROM public.aca_ciclos d
                    JOIN public.aca_ciclos h ON h.idioma_id = d.idioma_id AND h.nivel = d.nivel
                        AND (h.numero = d.numero + 1 OR (NEW.cubre_nivel AND h.numero > d.numero))
                    WHERE d.id = NEW.ciclo_id AND h.id = NEW.ciclo_hasta_id
                ) THEN
                    IF NEW.cubre_nivel THEN
                        RAISE EXCEPTION 'aca_grupos: el último ciclo de un grupo de nivel completo es del mismo idioma y nivel' USING ERRCODE = 'check_violation';
                    END IF;

                    RAISE EXCEPTION 'aca_grupos: el segundo ciclo de un grupo acelerado es el siguiente del mismo idioma y nivel' USING ERRCODE = 'check_violation';
                END IF;

                RETURN NEW;
            END;
            $$;
            DROP TRIGGER aca_grupos_ciclo_hasta ON aca_grupos;
            CREATE TRIGGER aca_grupos_ciclo_hasta BEFORE INSERT OR UPDATE OF ciclo_id, ciclo_hasta_id, cubre_nivel ON aca_grupos
                FOR EACH ROW EXECUTE FUNCTION aca_controlar_ciclo_hasta();

            COMMENT ON COLUMN aca_programas.regimen IS 'Régimen de ciclo que admiten sus grupos. Valores: regular, acelerado, ambos, nivel (un grupo cubre el nivel completo).';
            COMMENT ON COLUMN aca_esquemas_evaluacion.regimen IS 'Régimen al que se aplica: regular, acelerado o nivel (nivel completo); vacío para todos.';
            COMMENT ON COLUMN aca_periodos.tipo IS 'Tipo de periodo: mensual, o nivel para los grupos que cubren un nivel completo.';
            COMMENT ON COLUMN aca_grupos.cubre_nivel IS 'Indica si el grupo cubre el nivel completo, desde ciclo_id hasta ciclo_hasta_id.';
            COMMENT ON COLUMN aca_grupos.ciclo_hasta_id IS 'Último ciclo que cubre el grupo: el siguiente en un grupo acelerado, el último del nivel en uno de nivel completo; vacío en un grupo regular. Referencia a aca_ciclos.';
            SQL);
    }

    // Fails while whole-level groups, schemes or periods exist: the earlier structure cannot represent them.
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION aca_controlar_ciclo_hasta() RETURNS trigger
            LANGUAGE plpgsql
            SET search_path = pg_catalog, public, pg_temp
            AS $$
            BEGIN
                IF NEW.ciclo_hasta_id IS NOT NULL AND NOT EXISTS (
                    SELECT 1 FROM public.aca_ciclos d
                    JOIN public.aca_ciclos h ON h.idioma_id = d.idioma_id AND h.nivel = d.nivel AND h.numero = d.numero + 1
                    WHERE d.id = NEW.ciclo_id AND h.id = NEW.ciclo_hasta_id
                ) THEN
                    RAISE EXCEPTION 'aca_grupos: el segundo ciclo de un grupo acelerado es el siguiente del mismo idioma y nivel' USING ERRCODE = 'check_violation';
                END IF;

                RETURN NEW;
            END;
            $$;
            DROP TRIGGER aca_grupos_ciclo_hasta ON aca_grupos;
            CREATE TRIGGER aca_grupos_ciclo_hasta BEFORE INSERT OR UPDATE OF ciclo_id, ciclo_hasta_id ON aca_grupos
                FOR EACH ROW EXECUTE FUNCTION aca_controlar_ciclo_hasta();
            ALTER TABLE aca_grupos ADD CONSTRAINT aca_grupos_sin_nivel_check CHECK (NOT cubre_nivel);
            ALTER TABLE aca_grupos DROP CONSTRAINT aca_grupos_sin_nivel_check, DROP CONSTRAINT aca_grupos_cubre_nivel_check, DROP COLUMN cubre_nivel;

            ALTER TABLE aca_periodos
                DROP CONSTRAINT aca_periodos_anio_numero_tipo_unique,
                ADD CONSTRAINT aca_periodos_anio_numero_unique UNIQUE (anio, numero),
                DROP CONSTRAINT aca_periodos_tipo_conocido_check,
                DROP COLUMN tipo;

            ALTER TABLE aca_esquemas_evaluacion
                DROP CONSTRAINT aca_esquemas_evaluacion_regimen_conocido_check,
                ADD CONSTRAINT aca_esquemas_evaluacion_regimen_conocido_check CHECK (regimen IN ('regular', 'acelerado'));

            UPDATE aca_programas SET regimen = 'acelerado' WHERE regimen = 'nivel';
            ALTER TABLE aca_programas
                DROP CONSTRAINT aca_programas_regimen_valido_check,
                ADD CONSTRAINT aca_programas_regimen_valido_check CHECK (regimen IN ('regular', 'acelerado', 'ambos'));

            COMMENT ON COLUMN aca_programas.regimen IS 'Régimen de ciclo que admiten sus grupos. Valores: regular, acelerado, ambos.';
            COMMENT ON COLUMN aca_esquemas_evaluacion.regimen IS 'Régimen al que se aplica: regular o acelerado; vacío para ambos.';
            COMMENT ON COLUMN aca_grupos.ciclo_hasta_id IS 'Segundo ciclo que cubre un grupo acelerado: el siguiente del mismo idioma y nivel; vacío en un grupo regular. Referencia a aca_ciclos.';
            SQL);
    }
};
