<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Enums;

use App\Modules\Docencia\Models\ClaseDictada;

enum LlamadosTomados: string
{
    case InicioYCierre = 'inicio_y_cierre';
    case SoloCierre = 'solo_cierre';
    case SoloInicio = 'solo_inicio';
    case RegistroPosterior = 'registro_posterior';

    // A class saved before the two calls existed has none of them.
    public static function de(ClaseDictada $clase): ?self
    {
        return match (true) {
            $clase->registro_posterior => self::RegistroPosterior,
            $clase->llamado_inicio_en !== null && $clase->llamado_cierre_en !== null => self::InicioYCierre,
            $clase->llamado_cierre_en !== null => self::SoloCierre,
            $clase->llamado_inicio_en !== null => self::SoloInicio,
            default => null,
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::InicioYCierre => 'Inicio y cierre',
            self::SoloCierre => 'Solo cierre',
            self::SoloInicio => 'Solo inicio',
            self::RegistroPosterior => 'Registro posterior',
        };
    }
}
