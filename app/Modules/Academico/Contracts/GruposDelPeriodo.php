<?php

declare(strict_types=1);

namespace App\Modules\Academico\Contracts;

interface GruposDelPeriodo
{
    /**
     * @return list<int> every group of the period, cancelled ones included
     */
    public function __invoke(int $periodoId): array;
}
