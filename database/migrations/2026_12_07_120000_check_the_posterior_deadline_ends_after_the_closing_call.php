<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE sis_parametros ADD CONSTRAINT sis_parametros_posterior_check CHECK (posterior_horas_despues * 60 > asistencia_cierre_cierra_minutos_despues_del_fin)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE sis_parametros DROP CONSTRAINT sis_parametros_posterior_check');
    }
};
