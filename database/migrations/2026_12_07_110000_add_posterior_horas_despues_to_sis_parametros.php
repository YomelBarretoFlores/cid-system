<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sis_parametros', function (Blueprint $table): void {
            $table->smallInteger('posterior_horas_despues')->default(48);
        });

        DB::statement('ALTER TABLE sis_parametros ADD CONSTRAINT sis_parametros_posterior_rango_check CHECK (posterior_horas_despues BETWEEN 1 AND 720)');
        DB::statement("COMMENT ON COLUMN sis_parametros.posterior_horas_despues IS 'Horas después del fin de la clase hasta las que el docente puede hacer el registro posterior de la asistencia.'");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE sis_parametros DROP CONSTRAINT sis_parametros_posterior_rango_check');

        Schema::table('sis_parametros', function (Blueprint $table): void {
            $table->dropColumn('posterior_horas_despues');
        });
    }
};
