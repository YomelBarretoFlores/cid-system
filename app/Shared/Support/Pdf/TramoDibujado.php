<?php

declare(strict_types=1);

namespace App\Shared\Support\Pdf;

use Dompdf\Canvas;

final readonly class TramoDibujado
{
    /**
     * @param  list<float>  $anchos
     */
    public function __construct(public Canvas $lienzo, public int $filasSinDibujar, public array $anchos) {}
}
