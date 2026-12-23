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
            self::Nivel => 'Nivel completo',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function opciones(): array
    {
        return array_column(array_map(fn (self $tipo): array => [$tipo->value, $tipo->etiqueta()], self::cases()), 1, 0);
    }
}
