<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;

// The checks every text staff write for the home page goes through, whatever form it comes from.
final class TextoDePortada
{
    public static function requerido(mixed $valor, int $maximo, string $campo): string
    {
        $texto = self::opcional($valor, $maximo, $campo);
        throw_if($texto === null, ReglaDeNegocioIncumplida::class, "Completa {$campo}, hasta {$maximo} caracteres.");

        return $texto;
    }

    public static function opcional(mixed $valor, int $maximo, string $campo): ?string
    {
        $texto = trim(is_string($valor) ? $valor : '');
        throw_if(mb_strlen($texto) > $maximo, ReglaDeNegocioIncumplida::class, "Completa {$campo}, hasta {$maximo} caracteres.");

        return $texto === '' ? null : $texto;
    }

    public static function https(mixed $valor, string $campo): string
    {
        $url = self::requerido($valor, 255, $campo);
        throw_unless(filter_var($url, FILTER_VALIDATE_URL) !== false && str_starts_with($url, 'https://'), ReglaDeNegocioIncumplida::class, 'Escribe '.$campo.' completa, empezando con https://.');

        return $url;
    }
}
