<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Filament\Resources\Noticias\Pages;

use App\Modules\Tramites\Filament\Resources\Noticias\NoticiaResource;
use App\Modules\Tramites\Models\Noticia;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

final class EditNoticia extends EditRecord
{
    use GuardaLaNoticia;

    #[\Override]
    protected static string $resource = NoticiaResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Noticia
    {
        return $this->guardarNoticia((int) $record->getKey(), $data);
    }
}
