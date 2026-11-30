<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The alternate confirms the classes when the delegate was not present at the closing call.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE doc_delegados ADD COLUMN alterno_matricula_id bigint NULL');
        DB::statement('ALTER TABLE doc_delegados ADD CONSTRAINT doc_delegados_alterno_matricula_id_foreign FOREIGN KEY (alterno_matricula_id) REFERENCES mat_matriculas (id) ON DELETE RESTRICT');
        DB::statement('ALTER TABLE doc_delegados ADD CONSTRAINT doc_delegados_alterno_distinto_check CHECK (alterno_matricula_id IS NULL OR alterno_matricula_id <> matricula_id)');
        DB::statement('CREATE INDEX doc_delegados_alterno_matricula_id_index ON doc_delegados (alterno_matricula_id)');
        DB::statement("COMMENT ON COLUMN doc_delegados.alterno_matricula_id IS 'Matrícula del estudiante alterno, que confirma las clases cuando el delegado no estuvo presente en el llamado de cierre.'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX doc_delegados_alterno_matricula_id_index');
        DB::statement('ALTER TABLE doc_delegados DROP CONSTRAINT doc_delegados_alterno_distinto_check');
        DB::statement('ALTER TABLE doc_delegados DROP CONSTRAINT doc_delegados_alterno_matricula_id_foreign');
        DB::statement('ALTER TABLE doc_delegados DROP COLUMN alterno_matricula_id');
    }
};
