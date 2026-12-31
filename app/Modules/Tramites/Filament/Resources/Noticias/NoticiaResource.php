<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Filament\Resources\Noticias;

use App\Modules\Tramites\Enums\EstadoDeNoticia;
use App\Modules\Tramites\Filament\Resources\Noticias\Pages\CreateNoticia;
use App\Modules\Tramites\Filament\Resources\Noticias\Pages\EditNoticia;
use App\Modules\Tramites\Filament\Resources\Noticias\Pages\ListNoticias;
use App\Modules\Tramites\Filament\Resources\Noticias\Schemas\NoticiaForm;
use App\Modules\Tramites\Models\Noticia;
use App\Shared\Support\Filament\ClaveDeRegistroValidada;
use App\Shared\Support\Filament\TitulosEnMayusculaInicial;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

final class NoticiaResource extends Resource
{
    use ClaveDeRegistroValidada;
    use TitulosEnMayusculaInicial;

    #[\Override]
    protected static ?string $model = Noticia::class;

    #[\Override]
    protected static ?string $slug = 'noticias';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    #[\Override]
    protected static ?int $navigationSort = 0;

    #[\Override]
    protected static ?string $navigationLabel = 'Noticias de la web';

    #[\Override]
    protected static ?string $modelLabel = 'noticia';

    #[\Override]
    protected static ?string $pluralModelLabel = 'noticias de la web';

    #[\Override]
    protected static ?string $recordTitleAttribute = 'titulo';

    public static function form(Schema $schema): Schema
    {
        return NoticiaForm::configurar($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('titulo')->label('Título')->searchable()->wrap(),
                TextColumn::make('publicar_desde')->label('Desde')->date('d/m/Y')->sortable(),
                TextColumn::make('publicar_hasta')->label('Hasta')->date('d/m/Y')->placeholder('Sin límite'),
                TextColumn::make('estado')->label('Estado')->state(fn (Noticia $record): EstadoDeNoticia => $record->estado()),
                TextColumn::make('codigo')->label('Enlace para compartir')->state(fn (Noticia $record): string => $record->direccion())
                    ->limit(40)->copyable()->copyMessage('Enlace copiado')->tooltip('Pulse para copiar'),
            ])
            ->defaultSort(fn ($query) => $query->orderByDesc('publicar_desde')->orderByDesc('id'))
            ->filters([TernaryFilter::make('activa')->label('Visible en la web')])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNoticias::route('/'),
            'create' => CreateNoticia::route('/create'),
            'edit' => EditNoticia::route('/{record}/edit'),
        ];
    }
}
