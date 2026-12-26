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
            CREATE INDEX per_personas_nombre_sin_tildes_index ON per_personas USING gin ((translate(apellido_paterno || ' ' || coalesce(apellido_materno || ' ', '') || nombres, 'ÁÀÄÂÉÈËÊÍÌÏÎÓÒÖÔÚÙÜÛÑáàäâéèëêíìïîóòöôúùüûñ', 'AAAAEEEEIIIIOOOOUUUUNaaaaeeeeiiiioooouuuun')) gin_trgm_ops)
            SQL);
        DB::statement('CREATE INDEX per_personas_numero_documento_index ON per_personas (numero_documento text_pattern_ops)');
    }

    // The extension stays: other indexes may use it.
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS per_personas_numero_documento_index');
        DB::statement('DROP INDEX IF EXISTS per_personas_nombre_sin_tildes_index');
    }
};
