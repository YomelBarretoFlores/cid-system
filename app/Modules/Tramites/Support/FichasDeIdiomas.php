<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Shared\Ui\Formato;
use Illuminate\Support\Arr;

// What the home says of each language, the same on the globe and on its card: the catalog data of the registered ones, the published data of the rest.
final class FichasDeIdiomas
{
    private const array NIVELES = ['Básico', 'Intermedio', 'Avanzado'];

    /**
     * @param  list<array{nombre: string, ciclos: int, grupos: int, horas: array{int, int}|null, modalidades: list<string>, matriculaDesde: string|null}>  $idiomas
     * @param  list<string>  $otrosIdiomas
     * @param  list<array{nombre: string, ciclos: array{int, int, int}|null}>  $anunciados
     * @return list<array{nombre: string, grupos: int, datos: array<string, string>, resumen: string}>
     */
    public static function de(array $idiomas, array $otrosIdiomas, array $anunciados, bool $hayGruposPublicados): array
    {
        return [
            ...array_map(self::registrado(...), $idiomas),
            ...array_map(fn (string $nombre): array => self::publicado($nombre, IdiomasAnunciados::buscar($anunciados, $nombre)['ciclos'] ?? null, $hayGruposPublicados), $otrosIdiomas),
        ];
    }

    /**
     * @param  array{nombre: string, ciclos: int, grupos: int, horas: array{int, int}|null, modalidades: list<string>, matriculaDesde: string|null}  $idioma
     * @return array{nombre: string, grupos: int, datos: array<string, string>, resumen: string}
     */
    private static function registrado(array $idioma): array
    {
        $ciclos = match ($idioma['ciclos']) {
            0 => 'Informes en la oficina',
            1 => '1 (I)',
            default => $idioma['ciclos'].' (I a '.Formato::romano($idioma['ciclos']).')',
        };

        return [
            'nombre' => $idioma['nombre'],
            'grupos' => $idioma['grupos'],
            'datos' => array_filter([
                'Ciclos' => $ciclos,
                'Horas lectivas por ciclo' => $idioma['horas'] === null ? '' : implode(' a ', array_unique($idioma['horas'])),
                'Modalidades' => $idioma['modalidades'] === [] ? 'Sin grupos en este periodo' : Arr::join($idioma['modalidades'], ', ', ' y '),
                'Matrícula desde' => $idioma['matriculaDesde'] === null ? '' : 'S/ '.$idioma['matriculaDesde'],
            ], fn (string $dato): bool => $dato !== ''),
            'resumen' => "Ciclos: {$ciclos}.",
        ];
    }

    /**
     * @param  array{int, int, int}|null  $ciclos
     * @return array{nombre: string, grupos: int, datos: array<string, string>, resumen: string}
     */
    private static function publicado(string $nombre, ?array $ciclos, bool $hayGruposPublicados): array
    {
        return [
            'nombre' => $nombre,
            'grupos' => $hayGruposPublicados ? 0 : count(InformacionDelCentro::HORARIOS[$nombre] ?? []),
            'datos' => [],
            'resumen' => $ciclos === null
                ? 'Informes sobre niveles y apertura de grupos en la oficina del centro.'
                : implode(' · ', array_map(fn (string $nivel, int $cantidad): string => "{$nivel}: {$cantidad} ciclos", self::NIVELES, $ciclos)).'.',
        ];
    }
}
