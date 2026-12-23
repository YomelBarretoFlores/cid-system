<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Modules\Tramites\Models\Tramite;
use App\Shared\Ui\Formato;

final class PresentacionDelExamen
{
    // «15 de enero de 2027, 10:00, con Vega Ríos, Carlos».
    public static function texto(Tramite $tramite): ?string
    {
        return $tramite->examen_en === null ? null : Formato::fechaYHora($tramite->examen_en).", con {$tramite->examen_docente}";
    }
}
