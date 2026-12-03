<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// CILN registers its teachers with the name and DNI first and completes RUC, bank, account and condition later.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE doc_docentes ALTER COLUMN ruc DROP NOT NULL, ALTER COLUMN banco DROP NOT NULL, ALTER COLUMN cuenta_bancaria DROP NOT NULL, ALTER COLUMN condicion_laboral_id DROP NOT NULL');
        DB::statement('ALTER TABLE doc_docentes ADD CONSTRAINT doc_docentes_banco_con_cuenta_check CHECK ((banco IS NULL) = (cuenta_bancaria IS NULL))');
        DB::statement("COMMENT ON COLUMN doc_docentes.ruc IS 'RUC de 11 dígitos; nulo mientras no se registre.'");
        DB::statement("COMMENT ON COLUMN doc_docentes.condicion_laboral_id IS 'Condición laboral; nula mientras no se registre.'");
        DB::statement("COMMENT ON COLUMN doc_docentes.cuenta_bancaria IS 'Cuenta bancaria de abono, cifrada; nula junto con el banco mientras no se registre.'");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE doc_docentes DROP CONSTRAINT doc_docentes_banco_con_cuenta_check');
        DB::statement("COMMENT ON COLUMN doc_docentes.ruc IS 'RUC de 11 dígitos.'");
        DB::statement("COMMENT ON COLUMN doc_docentes.condicion_laboral_id IS 'Condición laboral.'");
        DB::statement("COMMENT ON COLUMN doc_docentes.cuenta_bancaria IS 'Cuenta bancaria de abono, cifrada.'");
        DB::statement('ALTER TABLE doc_docentes ALTER COLUMN ruc SET NOT NULL, ALTER COLUMN banco SET NOT NULL, ALTER COLUMN cuenta_bancaria SET NOT NULL, ALTER COLUMN condicion_laboral_id SET NOT NULL');
    }
};
