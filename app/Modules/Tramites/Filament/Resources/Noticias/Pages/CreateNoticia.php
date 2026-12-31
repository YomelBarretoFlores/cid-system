<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Filament\Resources\Noticias\Pages;

use App\Modules\Tramites\Filament\Resources\Noticias\NoticiaResource;
use App\Modules\Tramites\Models\Noticia;
use Filament\Resources\Pages\CreateRecord;

final class CreateNoticia extends CreateRecord
{
    use GuardaLaNoticia;

    #[\Override]
    protected static string $resource = NoticiaResource::class;

    #[\Override]
    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Noticia
    {
        return $this->guardarNoticia(null, $data);
    }
}
