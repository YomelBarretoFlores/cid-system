<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("COMMENT ON COLUMN aca_modalidades.usa_aula IS 'Indica si sus grupos se dictan en un aula; si no, el grupo es en línea.'");
        DB::statement("COMMENT ON COLUMN aca_grupos.enlace_virtual IS 'Enlace fijo de la clase virtual; vacío si el docente comparte uno distinto en cada clase.'");
    }

    public function down(): void
    {
        DB::statement("COMMENT ON COLUMN aca_modalidades.usa_aula IS 'Indica si sus grupos se dictan en un aula; si no, el grupo necesita el enlace de la clase.'");
        DB::statement("COMMENT ON COLUMN aca_grupos.enlace_virtual IS 'Enlace de la clase virtual.'");
    }
};
