<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The English plan has 26 cycles (10 Básico, 10 Intermedio, 6 Avanzado), numbered across the language.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE aca_ciclos DROP CONSTRAINT aca_ciclos_numero_check, ADD CONSTRAINT aca_ciclos_numero_check CHECK (numero BETWEEN 1 AND 40)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE aca_ciclos DROP CONSTRAINT aca_ciclos_numero_check, ADD CONSTRAINT aca_ciclos_numero_check CHECK (numero BETWEEN 1 AND 12)');
    }
};
