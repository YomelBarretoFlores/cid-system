<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// CILN teachers are service providers (locadores de servicio): no link with the university, hence no institutional email.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE doc_docentes ALTER COLUMN correo_institucional DROP NOT NULL');
        DB::statement("COMMENT ON COLUMN doc_docentes.correo_institucional IS 'Correo institucional; opcional, los locadores de servicio no lo tienen.'");
        DB::table('doc_condiciones_laborales')->where('codigo', 'tercero')->where('nombre', 'Tercero')->update(['nombre' => 'Locador de servicios', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('doc_condiciones_laborales')->where('codigo', 'tercero')->where('nombre', 'Locador de servicios')->update(['nombre' => 'Tercero', 'updated_at' => now()]);
        DB::statement("COMMENT ON COLUMN doc_docentes.correo_institucional IS 'Correo institucional.'");
        // Fails while a teacher has no email, rather than inventing one.
        DB::statement('ALTER TABLE doc_docentes ALTER COLUMN correo_institucional SET NOT NULL');
    }
};
