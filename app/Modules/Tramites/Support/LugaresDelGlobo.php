<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

// Where the globe can take a language: staff pick the place by name and the page knows where it is.
final class LugaresDelGlobo
{
    /** @var array<string, array{float, float}> latitude and longitude */
    private const array COORDENADAS = [
        'Alemania' => [52.5, 13.4],
        'Áncash, Perú' => [-9.53, -77.53],
        'Arabia Saudita' => [24.7, 46.7],
        'Argentina' => [-34.6, -58.4],
        'Australia' => [-33.9, 151.2],
        'Ayacucho, Perú' => [-13.16, -74.22],
        'Bélgica' => [50.85, 4.35],
        'Bolivia' => [-16.5, -68.15],
        'Brasil' => [-15.8, -47.9],
        'Canadá' => [45.4, -75.7],
        'China' => [39.9, 116.4],
        'Corea del Sur' => [37.6, 127.0],
        'Cusco, Perú' => [-13.52, -71.97],
        'Egipto' => [30.0, 31.2],
        'España' => [40.4, -3.7],
        'Estados Unidos' => [39.0, -98.0],
        'Francia' => [48.9, 2.4],
        'Grecia' => [38.0, 23.7],
        'India' => [28.6, 77.2],
        'Irlanda' => [53.3, -6.3],
        'Israel' => [31.8, 35.2],
        'Italia' => [41.9, 12.5],
        'Japón' => [35.7, 139.7],
        'México' => [19.4, -99.1],
        'Países Bajos' => [52.4, 4.9],
        'Portugal' => [38.7, -9.1],
        'Reino Unido' => [51.5, -0.1],
        'Rusia' => [55.8, 37.6],
        'Suiza' => [46.9, 7.4],
        'Turquía' => [39.9, 32.9],
    ];

    /**
     * @return array<string, string>
     */
    public static function opciones(): array
    {
        $nombres = array_keys(self::COORDENADAS);

        return array_combine($nombres, $nombres);
    }

    public static function existe(string $lugar): bool
    {
        return isset(self::COORDENADAS[$lugar]);
    }

    /**
     * @return array{float, float}|null
     */
    public static function coordenadas(string $lugar): ?array
    {
        return self::COORDENADAS[$lugar] ?? null;
    }
}
