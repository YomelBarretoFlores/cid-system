<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Modules\Tramites\Data\DatosDelCentro;

/**
 * What the center announces, ready for the page: plain arrays, since the cache unserializes only the classes it allows.
 *
 * @phpstan-import-type Programa from DatosDelCentro
 * @phpstan-import-type TramiteExplicado from DatosDelCentro
 */
final class PresentacionDelCentro
{
    /**
     * @return array{programas: list<array{nombre: string, para: string, inicio: string|null, datos: array<string, string>, primerMes: string}>, programasEditados: bool, notaDeProgramas: string, whatsapp: array{numero: string, enlace: string}, lugarDePago: string, tramites: array<string, list<TramiteExplicado>>, fut: string, idiomasAnunciados: list<array{nombre: string, saludo: string, lugar: string, foto: string|null, ciclos: array{int, int, int}|null, coordenadas: array{float, float}|null}>}
     */
    public static function de(DatosDelCentro $centro): array
    {
        $tramites = [];

        foreach ($centro->tramites as $tramite) {
            $tramites[$tramite['grupo']][] = $tramite;
        }

        return [
            'programas' => array_map(self::programa(...), $centro->programas),
            'programasEditados' => $centro->programasEditados(),
            'notaDeProgramas' => $centro->notaDeProgramas,
            'whatsapp' => ['numero' => implode(' ', str_split($centro->whatsapp, 3)), 'enlace' => "https://wa.me/51{$centro->whatsapp}"],
            'lugarDePago' => $centro->lugarDePago,
            'tramites' => $tramites,
            'fut' => FutDePortada::url($centro->fut),
            'idiomasAnunciados' => array_map(fn (array $idioma): array => [
                ...$idioma,
                'foto' => $idioma['foto'] === null ? null : ImagenDePortada::url($idioma['foto']),
                'coordenadas' => LugaresDelGlobo::coordenadas($idioma['lugar']),
            ], $centro->idiomas),
        ];
    }

    /**
     * @param  Programa  $programa
     * @return array{nombre: string, para: string, inicio: string|null, datos: array<string, string>, primerMes: string}
     */
    private static function programa(array $programa): array
    {
        $total = is_numeric($programa['matricula']) && is_numeric($programa['pension']) ? bcadd($programa['matricula'], $programa['pension'], 2) : $programa['pension'];

        return [
            'nombre' => $programa['nombre'],
            'para' => $programa['para'],
            'inicio' => $programa['inicio'],
            'datos' => [
                'Días' => $programa['dias'],
                'Horario' => $programa['horario'],
                'Duración del nivel' => $programa['duracion'],
                'Modalidad' => $programa['modalidad'],
                'Matrícula' => 'S/ '.$programa['matricula'],
                'Pensión mensual' => 'S/ '.$programa['pension'],
            ],
            'primerMes' => "S/ {$total}",
        ];
    }
}
