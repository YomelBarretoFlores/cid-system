<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The UNASAM identity manual (RCU 095-2024) names this motto as the official one; a motto the staff already edited is kept.
return new class extends Migration
{
    private const string ANTERIOR = 'Una Nueva Universidad para el Desarrollo';

    private const string OFICIAL = 'Del esfuerzo de sus hijos depende el progreso de los pueblos';

    public function up(): void
    {
        $this->cambiar(self::ANTERIOR, self::OFICIAL);
    }

    public function down(): void
    {
        $this->cambiar(self::OFICIAL, self::ANTERIOR);
    }

    private function cambiar(string $desde, string $hasta): void
    {
        DB::table('cer_datos_institucionales')->where('lema', $desde)->update(['lema' => $hasta, 'updated_at' => now()]);
    }
};
