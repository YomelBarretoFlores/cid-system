<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("COMMENT ON COLUMN users.usuario IS 'Usuario de ingreso: el número de documento (DNI) de docentes, estudiantes y del personal que lo tenga; nulo en las cuentas que solo ingresan con su correo.'");
        DB::statement("COMMENT ON COLUMN users.email IS 'Correo de la cuenta, en minúsculas; opcional, también sirve para ingresar. La cuenta tiene usuario, correo o ambos.'");
    }

    public function down(): void
    {
        DB::statement("COMMENT ON COLUMN users.usuario IS 'Usuario de ingreso de las cuentas del portal (docentes y estudiantes): su número de documento; nulo en las cuentas del personal, que ingresan con su correo.'");
        DB::statement("COMMENT ON COLUMN users.email IS 'Correo de la cuenta, en minúsculas; opcional en las cuentas del portal, que ingresan con su usuario.'");
    }
};
