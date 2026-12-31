<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Filament\Resources\Noticias\Pages;

use App\Modules\Tramites\Filament\Resources\Noticias\NoticiaResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListNoticias extends ListRecords
{
    #[\Override]
    protected static string $resource = NoticiaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ver')->label('Ver en la web')->color('gray')->url(fn (): string => route('portada').'#noticias', shouldOpenInNewTab: true),
            CreateAction::make()->label('Nueva noticia'),
        ];
    }
}
