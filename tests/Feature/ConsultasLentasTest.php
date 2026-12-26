<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

it('logs a slow query with its time and without the values it searched for', function (): void {
    Log::spy();

    DB::select('select pg_sleep(0.55), ?::text as documento where 1 in (1, 2, 3)', ['45678901']);
    DB::select('select ?::text as documento', ['45678901']);

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $mensaje, array $contexto): bool => $mensaje === 'Consulta lenta.'
        && $contexto['ms'] >= 500
        && str_contains($contexto['sql'], 'pg_sleep')
        && str_ends_with($contexto['sql'], 'where 1 in (…)')
        && ! str_contains(json_encode($contexto, JSON_THROW_ON_ERROR), '45678901'));
});
