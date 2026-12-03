<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Accounts created with an email get the document number as username, so they sign in without depending on email.
// A number already taken, or shared by two records, is left for the office to settle.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            WITH candidatos AS (
                SELECT p.user_id, upper(btrim(p.numero_documento)) AS usuario
                FROM per_personas p
                JOIN users u ON u.id = p.user_id
                WHERE u.usuario IS NULL AND char_length(btrim(p.numero_documento)) BETWEEN 1 AND 20
            ), unicos AS (
                SELECT c.user_id, c.usuario
                FROM candidatos c
                WHERE (SELECT count(*) FROM candidatos o WHERE o.usuario = c.usuario) = 1
                  AND NOT EXISTS (SELECT 1 FROM users o WHERE o.usuario = c.usuario)
            )
            UPDATE users u SET usuario = unicos.usuario
            FROM unicos
            WHERE u.id = unicos.user_id
            SQL);
        DB::statement("COMMENT ON COLUMN users.usuario IS 'Usuario de ingreso de las cuentas del portal (docentes y estudiantes): su número de documento; nulo en las cuentas del personal, que ingresan con su correo.'");
        DB::statement("COMMENT ON COLUMN users.email IS 'Correo de la cuenta, en minúsculas; opcional en las cuentas del portal, que ingresan con su usuario.'");
    }

    // The username stays: nothing tells an account given here from one that already had it.
    public function down(): void {}
};
