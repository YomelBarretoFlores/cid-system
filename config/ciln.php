<?php

declare(strict_types=1);

return [
    'respaldos' => [
        // Off until the backup disk is agreed with the DSTI (pending decision #5); see docs/despliegue.md.
        'programados' => (bool) env('CILN_RESPALDOS_PROGRAMADOS', false),
    ],
];
