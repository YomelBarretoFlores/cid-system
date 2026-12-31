<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Enums;

use Filament\Support\Contracts\HasLabel;

// Where the button of a news item leads; WhatsApp follows the number of the center, so changing it needs no edit here.
enum DestinoDeNoticia: string implements HasLabel
{
    case Whatsapp = 'whatsapp';
    case Horarios = 'horarios';
    case Ingresar = 'ingresar';
    case Enlace = 'enlace';

    public function getLabel(): string
    {
        return match ($this) {
            self::Whatsapp => 'WhatsApp del centro',
            self::Horarios => 'Horarios de los cursos',
            self::Ingresar => 'Ingreso al sistema',
            self::Enlace => 'Otra dirección',
        };
    }
}
