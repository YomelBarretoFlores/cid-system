<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Support\Facades\DB;

final class ConteoDeConsultas
{
    public static function de(Closure $accion): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $accion();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    }
}
