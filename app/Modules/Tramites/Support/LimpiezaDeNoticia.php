<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Modules\Tramites\Enums\DestinoDeNoticia;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;
use Throwable;

final class LimpiezaDeNoticia
{
    /**
     * @param  array<string, mixed>  $datos
     * @return array{titulo: string, detalle: string, publicar_desde: string, publicar_hasta: string|null, activa: bool, destino: DestinoDeNoticia|null, enlace: string|null, accion: string|null}
     */
    public static function de(array $datos): array
    {
        $desde = self::fecha($datos['publicar_desde'] ?? null);
        $hasta = self::fecha($datos['publicar_hasta'] ?? null);
        throw_if($desde === null, ReglaDeNegocioIncumplida::class, 'Indica desde qué día se muestra la noticia.');
        throw_if($hasta !== null && $hasta < $desde, ReglaDeNegocioIncumplida::class, 'El último día de la noticia no puede ser anterior al primero.');

        return [
            'titulo' => TextoDePortada::requerido($datos['titulo'] ?? null, 150, 'el título de la noticia'),
            'detalle' => TextoDePortada::requerido($datos['detalle'] ?? null, 1000, 'el texto de la noticia'),
            'publicar_desde' => $desde,
            'publicar_hasta' => $hasta,
            'activa' => filter_var($datos['activa'] ?? true, FILTER_VALIDATE_BOOL),
            ...self::boton($datos),
        ];
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array{destino: DestinoDeNoticia|null, enlace: string|null, accion: string|null}
     */
    private static function boton(array $datos): array
    {
        $elegido = $datos['destino'] ?? null;

        if ($elegido === null || $elegido === '') {
            return ['destino' => null, 'enlace' => null, 'accion' => null];
        }

        $destino = $elegido instanceof DestinoDeNoticia ? $elegido : DestinoDeNoticia::tryFrom(is_string($elegido) ? $elegido : '');
        throw_if($destino === null, ReglaDeNegocioIncumplida::class, 'Elige a dónde lleva el botón de la noticia.');

        return [
            'destino' => $destino,
            'enlace' => $destino === DestinoDeNoticia::Enlace ? TextoDePortada::https($datos['enlace'] ?? null, 'la dirección del botón') : null,
            'accion' => TextoDePortada::requerido($datos['accion'] ?? null, 60, 'el texto del botón'),
        ];
    }

    private static function fecha(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($valor instanceof \DateTimeInterface ? $valor : (is_string($valor) ? $valor : '-'))->toDateString();
        } catch (Throwable) {
            throw new ReglaDeNegocioIncumplida('Escribe fechas válidas para la noticia.');
        }
    }
}
