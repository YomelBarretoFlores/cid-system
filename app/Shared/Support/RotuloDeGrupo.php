<?php

declare(strict_types=1);

namespace App\Shared\Support;

// Some centers name their groups «Grupo A»; the word is not repeated before such a code.
final class RotuloDeGrupo
{
    public static function de(string $codigo): string
    {
        return self::empiezaConGrupo($codigo) ? $codigo : "Grupo {$codigo}";
    }

    public static function delGrupo(string $codigo): string
    {
        return self::empiezaConGrupo($codigo) ? "del {$codigo}" : "del grupo {$codigo}";
    }

    private static function empiezaConGrupo(string $codigo): bool
    {
        return str_starts_with(mb_strtolower($codigo), 'grupo ');
    }
}
