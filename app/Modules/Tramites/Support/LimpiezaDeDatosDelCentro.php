<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Modules\Tramites\Data\DatosDelCentro;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;

/**
 * What the page announces of the center, checked; what equals the published information is stored empty, so it follows the system.
 *
 * @phpstan-import-type Programa from DatosDelCentro
 * @phpstan-import-type TramiteExplicado from DatosDelCentro
 * @phpstan-import-type IdiomaAnunciado from DatosDelCentro
 */
final class LimpiezaDeDatosDelCentro
{
    public const int MAXIMO_DE_PROGRAMAS = 6;

    public const int MAXIMO_DE_TRAMITES = 24;

    public const int MAXIMO_DE_IDIOMAS = 16;

    /**
     * @param  array<string, mixed>  $datos
     * @return array{programas: list<Programa>|null, nota_programas: string|null, whatsapp: string|null, lugar_de_pago: string|null, tramites: list<TramiteExplicado>|null, idiomas: list<IdiomaAnunciado>|null}
     */
    public static function de(array $datos, DatosDelCentro $actuales): array
    {
        $publicados = new DatosDelCentro;

        return [
            'programas' => self::propio(self::filas($datos['programas'] ?? $actuales->programas, self::MAXIMO_DE_PROGRAMAS, 'los programas', self::programa(...)), $publicados->programas),
            'nota_programas' => self::propio(TextoDePortada::requerido($datos['nota_programas'] ?? $actuales->notaDeProgramas, 400, 'la nota de los programas'), $publicados->notaDeProgramas),
            'whatsapp' => self::propio(self::whatsapp($datos['whatsapp'] ?? $actuales->whatsapp), $publicados->whatsapp),
            'lugar_de_pago' => self::propio(TextoDePortada::requerido($datos['lugar_de_pago'] ?? $actuales->lugarDePago, 250, 'dónde se paga'), $publicados->lugarDePago),
            'tramites' => self::propio(self::filas($datos['tramites'] ?? $actuales->tramites, self::MAXIMO_DE_TRAMITES, 'los trámites', self::tramite(...)), $publicados->tramites),
            'idiomas' => self::propio(self::idiomas($datos['idiomas'] ?? $actuales->idiomas, $actuales->idiomas), $publicados->idiomas),
        ];
    }

    /**
     * @template T
     *
     * @param  T  $valor
     * @param  T  $publicado
     * @return T|null
     */
    private static function propio(mixed $valor, mixed $publicado): mixed
    {
        // Loose on purpose: JSON columns do not keep the order of the keys.
        return $valor == $publicado ? null : $valor;
    }

    /**
     * @template T of array<string, mixed>
     *
     * @param  callable(array<mixed>): T  $limpiar
     * @return list<T>
     */
    private static function filas(mixed $valor, int $maximo, string $nombre, callable $limpiar): array
    {
        $filas = is_array($valor) ? array_values($valor) : [];
        throw_if($filas === [] || count($filas) > $maximo, ReglaDeNegocioIncumplida::class, "Registra de 1 a {$maximo} filas en {$nombre}.");

        return array_map(fn (mixed $fila): array => $limpiar(is_array($fila) ? $fila : []), $filas);
    }

    private static function whatsapp(mixed $valor): string
    {
        $digitos = (string) preg_replace('/\D/', '', is_string($valor) ? $valor : '');
        throw_unless(preg_match('/^9\d{8}$/', $digitos) === 1, ReglaDeNegocioIncumplida::class, 'Escribe el WhatsApp del centro con sus 9 dígitos, empezando con 9.');

        return $digitos;
    }

    /**
     * @param  array<mixed>  $fila
     * @return Programa
     */
    private static function programa(array $fila): array
    {
        $texto = fn (string $campo, int $maximo, string $nombre): string => TextoDePortada::requerido($fila[$campo] ?? null, $maximo, "{$nombre} de cada programa");

        return [
            'nombre' => $texto('nombre', 80, 'el nombre'),
            'para' => $texto('para', 200, 'la descripción'),
            'inicio' => self::dia($fila['inicio'] ?? null),
            'dias' => $texto('dias', 100, 'los días'),
            'horario' => $texto('horario', 100, 'el horario'),
            'duracion' => $texto('duracion', 60, 'la duración'),
            'modalidad' => $texto('modalidad', 60, 'la modalidad'),
            'matricula' => self::monto($fila['matricula'] ?? null),
            'pension' => self::monto($fila['pension'] ?? null),
        ];
    }

    private static function dia(mixed $valor): ?string
    {
        $texto = TextoDePortada::opcional($valor, 30, 'la fecha de inicio de cada programa');

        if ($texto === null) {
            return null;
        }

        $dia = substr($texto, 0, 10);
        throw_unless(CarbonImmutable::hasFormatWithModifiers($dia, 'Y-m-d') && CarbonImmutable::parse($dia)->toDateString() === $dia, ReglaDeNegocioIncumplida::class, 'Escribe una fecha de inicio válida.');

        return $dia;
    }

    /**
     * @return numeric-string
     */
    private static function monto(mixed $valor): string
    {
        $monto = is_int($valor) || is_float($valor) ? (string) $valor : trim(is_string($valor) ? $valor : '');
        throw_unless(preg_match('/^\d{1,5}(\.\d{1,2})?$/', $monto) === 1 && is_numeric($monto), ReglaDeNegocioIncumplida::class, 'Escribe los montos de cada programa en soles, con hasta dos decimales.');

        return bcadd($monto, '0', 2);
    }

    /**
     * @param  array<mixed>  $fila
     * @return TramiteExplicado
     */
    private static function tramite(array $fila): array
    {
        $texto = fn (string $campo, int $maximo, string $nombre): string => TextoDePortada::requerido($fila[$campo] ?? null, $maximo, "{$nombre} de cada trámite");

        return [
            'grupo' => $texto('grupo', 60, 'el grupo'),
            'nombre' => $texto('nombre', 100, 'el nombre'),
            'para' => $texto('para', 250, 'la descripción'),
            'requisitos' => self::requisitos($fila['requisitos'] ?? null),
            'costo' => $texto('costo', 150, 'el costo'),
            'aviso' => TextoDePortada::opcional($fila['aviso'] ?? null, 300, 'el aviso de cada trámite'),
        ];
    }

    /**
     * One requirement per line, as the form asks for them.
     *
     * @return list<string>
     */
    private static function requisitos(mixed $valor): array
    {
        $lineas = is_array($valor) ? $valor : preg_split('/\R/u', is_string($valor) ? $valor : '');
        $requisitos = array_values(array_filter(array_map(fn (mixed $linea): ?string => TextoDePortada::opcional($linea, 200, 'cada requisito'), $lineas ?: [])));
        throw_if($requisitos === [] || count($requisitos) > 12, ReglaDeNegocioIncumplida::class, 'Escribe de 1 a 12 requisitos por trámite, uno por línea.');

        return $requisitos;
    }

    /**
     * @param  list<IdiomaAnunciado>  $actuales
     * @return list<IdiomaAnunciado>
     */
    private static function idiomas(mixed $valor, array $actuales): array
    {
        $fotos = array_column($actuales, 'foto');
        $idiomas = self::filas($valor, self::MAXIMO_DE_IDIOMAS, 'los idiomas', fn (array $fila): array => self::idioma($fila, $fotos));
        $raices = array_map(fn (array $idioma): string => IdiomasAnunciados::raiz($idioma['nombre']), $idiomas);
        throw_if(count(array_unique($raices)) !== count($raices), ReglaDeNegocioIncumplida::class, 'Registra cada idioma una sola vez.');

        return $idiomas;
    }

    /**
     * @param  array<mixed>  $fila
     * @param  array<int, string|null>  $fotos  the ones the page already has: a row never names another file
     * @return IdiomaAnunciado
     */
    private static function idioma(array $fila, array $fotos): array
    {
        $lugar = TextoDePortada::requerido($fila['lugar'] ?? null, 60, 'el lugar de cada idioma');
        throw_unless(LugaresDelGlobo::existe($lugar), ReglaDeNegocioIncumplida::class, 'Elige de la lista el lugar de cada idioma.');
        $foto = $fila['foto'] ?? null;
        throw_unless($foto === null || $foto === '' || in_array($foto, $fotos, true), ReglaDeNegocioIncumplida::class, 'La foto de un idioma cambió mientras editabas. Vuelve a abrir la página e inténtalo de nuevo.');

        return [
            'nombre' => TextoDePortada::requerido($fila['nombre'] ?? null, 60, 'el nombre de cada idioma'),
            'saludo' => TextoDePortada::requerido($fila['saludo'] ?? null, 40, 'el saludo de cada idioma'),
            'lugar' => $lugar,
            'foto' => is_string($foto) && $foto !== '' ? $foto : null,
            'ciclos' => self::ciclos($fila['ciclos'] ?? null),
        ];
    }

    /**
     * @return array{int, int, int}|null
     */
    private static function ciclos(mixed $valor): ?array
    {
        $ciclos = array_map(fn (mixed $cantidad): mixed => $cantidad === '' ? null : $cantidad, is_array($valor) ? array_values($valor) : []);

        if (array_filter($ciclos, fn (mixed $cantidad): bool => $cantidad !== null) === []) {
            return null;
        }

        $enteros = array_map(fn (mixed $cantidad): int|false => filter_var($cantidad, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 24]]), $ciclos);
        throw_unless(count($enteros) === 3 && ! in_array(false, $enteros, true), ReglaDeNegocioIncumplida::class, 'Indica los ciclos de los tres niveles, de 1 a 24, o deja los tres vacíos.');

        return [(int) $enteros[0], (int) $enteros[1], (int) $enteros[2]];
    }
}
