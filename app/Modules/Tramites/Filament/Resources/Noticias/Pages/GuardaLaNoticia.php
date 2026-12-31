<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Filament\Resources\Noticias\Pages;

use App\Modules\Tramites\Actions\GuardarNoticia;
use App\Modules\Tramites\Filament\Resources\Noticias\NoticiaResource;
use App\Modules\Tramites\Models\Noticia;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use App\Shared\Support\Filament\AccionDeNegocio;
use Filament\Support\Exceptions\Halt;

trait GuardaLaNoticia
{
    /**
     * @param  array<string, mixed>  $datos
     */
    private function guardarNoticia(?int $id, array $datos): Noticia
    {
        try {
            return app(GuardarNoticia::class)($id, $datos, AccionDeNegocio::usuario());
        } catch (ReglaDeNegocioIncumplida $error) {
            AccionDeNegocio::notificarError($error);

            throw new Halt($error->getMessage(), $error->getCode(), $error);
        }
    }

    protected function getRedirectUrl(): string
    {
        return NoticiaResource::getUrl('index');
    }
}
