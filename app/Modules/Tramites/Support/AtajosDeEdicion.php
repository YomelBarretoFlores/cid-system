<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Modules\Tramites\Actions\GuardarNoticia;
use App\Modules\Tramites\Actions\GuardarTextosDePortada;
use App\Modules\Tramites\Filament\Pages\EditarContenidoDePortada;
use App\Modules\Tramites\Filament\Pages\Schemas\FormularioDeContenidoDePortada;
use App\Modules\Tramites\Filament\Resources\Noticias\NoticiaResource;
use App\Shared\Auth\Models\User;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;

// The «Editar» links of the home page, only for staff who can open the form or the news list each one leads to; built per visit, never cached.
final readonly class AtajosDeEdicion
{
    public const string NOTICIAS = 'publicar-noticias';

    private const string PANEL = 'admin';

    /**
     * @return array<string, array{url: string, nombre: string}> keyed by public section
     */
    public function __invoke(?Authenticatable $usuario): array
    {
        $panel = Filament::getPanel(self::PANEL);

        if (! $usuario instanceof User || ! $panel instanceof Panel || ! $usuario->canAccessPanel($panel)) {
            return [];
        }

        $noticias = GuardarNoticia::puedeGuardar($usuario) ? [self::NOTICIAS => ['url' => NoticiaResource::getUrl(panel: self::PANEL), 'nombre' => 'Noticias de la web']] : [];

        if (! GuardarTextosDePortada::puedeGuardar($usuario)) {
            return $noticias;
        }

        $formulario = EditarContenidoDePortada::getUrl(panel: self::PANEL);

        $atajos = $noticias;

        foreach (FormularioDeContenidoDePortada::bloques() as $clave => $nombre) {
            $atajos[$clave] = ['url' => "{$formulario}#seccion-{$clave}", 'nombre' => $nombre];
        }

        return $atajos;
    }
}
