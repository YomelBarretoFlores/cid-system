<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Enums;

enum EstadoAsistencia: string
{
    case Presente = 'presente';
    case Falta = 'falta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Presente => 'Presente',
            self::Falta => 'Ausente',
        };
    }

    // The closing call wins (a late arrival turns present, one who left early turns absent); without it, the first call counts.
    public static function efectivo(?self $inicio, ?self $cierre): self
    {
        return $cierre ?? $inicio ?? self::Falta;
    }
}
