<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Enums;

use Filament\Support\Contracts\HasLabel;

enum EstadoDeNoticia implements HasLabel
{
    case Publicada;
    case Programada;
    case Vencida;
    case Oculta;

    public static function en(string $dia, string $desde, ?string $hasta, bool $activa): self
    {
        return match (true) {
            ! $activa => self::Oculta,
            $dia < $desde => self::Programada,
            $hasta !== null && $dia > $hasta => self::Vencida,
            default => self::Publicada,
        };
    }

    public function getLabel(): string
    {
        return $this->name;
    }
}
