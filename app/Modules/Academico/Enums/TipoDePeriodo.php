<?php

declare(strict_types=1);

namespace App\Modules\Academico\Enums;

enum TipoDePeriodo: string
{
    case Mensual = 'mensual';
    case Nivel = 'nivel';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Mensual => 'Mensual',
            self::Nivel => 'Posgrado (nivel completo)',
        };
    }

    public static function delPrograma(RegimenDePrograma $regimen): self
    {
        return $regimen->cubreNivel() ? self::Nivel : self::Mensual;
    }
}
