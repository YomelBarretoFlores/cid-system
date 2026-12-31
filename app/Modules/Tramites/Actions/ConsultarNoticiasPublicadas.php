<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Actions;

use App\Modules\Tramites\Enums\DestinoDeNoticia;
use App\Modules\Tramites\Models\Noticia;
use App\Modules\Tramites\Support\ImagenDePortada;
use App\Modules\Tramites\Support\InformacionDelCentro;
use App\Shared\Ui\Formato;
use Carbon\CarbonImmutable;

/**
 * @phpstan-type NoticiaPublicada array{codigo: string, fecha: string, titulo: string, detalle: string, destino: string|null, url: string|null, accion: string|null, afiches: list<array{url: string, miniatura: string, ancho: int, alto: int, descripcion: string}>}
 */
final readonly class ConsultarNoticiasPublicadas
{
    /**
     * @return list<NoticiaPublicada> plain arrays, most recent first: the cache of the page unserializes only the classes it allows
     */
    public function __invoke(CarbonImmutable $dia): array
    {
        return array_values(Noticia::query()->publicadas($dia->toDateString())->get()->map(fn (Noticia $noticia): array => [
            'codigo' => $noticia->codigo,
            'fecha' => Formato::fechaLarga($noticia->publicar_desde),
            'titulo' => $noticia->titulo,
            'detalle' => $noticia->detalle,
            'destino' => $noticia->destino?->value,
            'url' => $this->url($noticia),
            'accion' => $noticia->accion,
            'afiches' => array_map(fn (array $afiche): array => [
                'url' => ImagenDePortada::url($afiche['archivo']),
                'miniatura' => ImagenDePortada::url($afiche['miniatura']),
                'ancho' => $afiche['ancho'],
                'alto' => $afiche['alto'],
                'descripcion' => $afiche['descripcion'],
            ], $noticia->afiches),
        ])->all());
    }

    private function url(Noticia $noticia): ?string
    {
        return match ($noticia->destino) {
            DestinoDeNoticia::Whatsapp => InformacionDelCentro::ENLACE_DE_WHATSAPP,
            DestinoDeNoticia::Horarios => '#oferta',
            DestinoDeNoticia::Ingresar => route('ingresar', absolute: false),
            DestinoDeNoticia::Enlace => $noticia->enlace,
            null => null,
        };
    }
}
