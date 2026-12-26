<?php

declare(strict_types=1);

namespace App\Shared\Support\Database;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Log;

// Only the statement is logged, never its bound values: they carry names and documents (Ley 29733).
final class RegistroDeConsultasLentas
{
    private const int MILISEGUNDOS = 500;

    public static function anotar(QueryExecuted $consulta): void
    {
        if ($consulta->time < self::MILISEGUNDOS) {
            return;
        }

        Log::warning('Consulta lenta.', ['ms' => (int) round($consulta->time), 'sql' => $consulta->sql]);
    }
}
