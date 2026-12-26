<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The name search looks for any part of the name, which only a trigram index can serve.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement(<<<'SQL'
            CREATE INDEX cer_documentos_estudiante_sin_tildes_index ON cer_documentos USING gin ((translate(estudiante_nombre, 'ÁÀÄÂÉÈËÊÍÌÏÎÓÒÖÔÚÙÜÛÑáàäâéèëêíìïîóòöôúùüûñ', 'AAAAEEEEIIIIOOOOUUUUNaaaaeeeeiiiioooouuuun')) gin_trgm_ops)
            SQL);
        // The search looks in the code or the name; without this one, neither index is used.
        DB::statement('CREATE INDEX cer_documentos_codigo_trigramas_index ON cer_documentos USING gin ((codigo::text) gin_trgm_ops)');
    }

    // The extension stays: other indexes may use it.
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS cer_documentos_codigo_trigramas_index');
        DB::statement('DROP INDEX IF EXISTS cer_documentos_estudiante_sin_tildes_index');
    }
};
