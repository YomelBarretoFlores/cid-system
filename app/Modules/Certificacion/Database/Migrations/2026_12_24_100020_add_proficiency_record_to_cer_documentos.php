<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->tipos("'constancia_matricula', 'constancia_notas', 'certificado_nivel', 'constancia_acreditacion', 'constancia_suficiencia'");
        DB::statement("ALTER TABLE cer_documentos ADD CONSTRAINT cer_documentos_suficiencia_check CHECK (tipo <> 'constancia_suficiencia' OR (nivel IS NOT NULL AND nota_final IS NOT NULL))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE cer_documentos DROP CONSTRAINT cer_documentos_suficiencia_check');
        $this->tipos("'constancia_matricula', 'constancia_notas', 'certificado_nivel', 'constancia_acreditacion'");
    }

    /**
     * @param  literal-string  $valores
     */
    private function tipos(string $valores): void
    {
        DB::statement('ALTER TABLE cer_documentos DROP CONSTRAINT cer_documentos_tipo_check');
        DB::statement("ALTER TABLE cer_documentos ADD CONSTRAINT cer_documentos_tipo_check CHECK (tipo IN ({$valores}))");
    }
};
