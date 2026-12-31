<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Filament\Resources\Noticias\Schemas;

use App\Modules\Tramites\Enums\DestinoDeNoticia;
use App\Modules\Tramites\Support\AfichesDeNoticia;
use App\Modules\Tramites\Support\FotoDePortada;
use App\Modules\Tramites\Support\ImagenDePortada;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\ImageEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

final class NoticiaForm
{
    public static function configurar(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Noticia')->columns(2)->schema([
                TextInput::make('titulo')->label('Título')->required()->maxLength(150)->columnSpanFull(),
                Textarea::make('detalle')->label('Texto')->required()->maxLength(1000)->rows(4)->columnSpanFull(),
                DatePicker::make('publicar_desde')->label('Mostrar desde')->required()->default(fn (): string => now('America/Lima')->toDateString())
                    ->helperText('También es la fecha que se lee en la noticia. Con una fecha futura, se publica sola ese día.'),
                DatePicker::make('publicar_hasta')->label('Mostrar hasta')->afterOrEqual('publicar_desde')->helperText('Opcional. Después de ese día deja de mostrarse.'),
                Toggle::make('activa')->label('Visible en la web')->default(true)->helperText('Desactívelo para retirar la noticia sin perderla.'),
            ]),
            Section::make('Botón')->description('Opcional: a dónde lleva la noticia.')->columns(2)->schema([
                Select::make('destino')->label('Lleva a')->options(DestinoDeNoticia::class)->placeholder('Sin botón')->live(),
                TextInput::make('accion')->label('Texto del botón')->placeholder('Pedir informes por WhatsApp')->maxLength(60)
                    ->visible(fn (Get $get): bool => filled($get('destino')))->required(),
                TextInput::make('enlace')->label('Dirección')->placeholder('https://')->url()->startsWith(['https://'])->maxLength(255)->columnSpanFull()
                    ->visible(fn (Get $get): bool => self::esEnlace($get('destino')))->required(),
            ]),
            Section::make('Afiches')->description('Opcional. El primero se muestra grande y cada uno se abre completo al pulsarlo.')->schema([self::afiches()]),
        ]);
    }

    private static function afiches(): Repeater
    {
        return Repeater::make('afiches')->hiddenLabel()->reorderable()->defaultItems(0)->maxItems(AfichesDeNoticia::MAXIMO)->addActionLabel('Agregar afiche')->columns(2)->grid(['lg' => 2])
            ->schema([
                Hidden::make('archivo'),
                self::guardado(),
                FileUpload::make('imagen')->label('Imagen (JPG, PNG o WebP)')
                    ->image()->disk(FotoDePortada::DISCO)->acceptedFileTypes(array_keys(FotoDePortada::EXTENSIONES))->maxSize(ImagenDePortada::MAXIMO_KB)->storeFiles(false)
                    ->helperText('Hasta '.(ImagenDePortada::MAXIMO_KB / 1024).' MB.')
                    ->visible(fn (Get $get): bool => blank($get('archivo')))->required(),
                Textarea::make('descripcion')->label('Qué dice el afiche')->required()->maxLength(200)->rows(3)
                    ->helperText('Lo leen quienes no pueden ver la imagen.'),
            ]);
    }

    private static function guardado(): ImageEntry
    {
        return ImageEntry::make('vista')->label('Imagen')->imageHeight(150)
            ->state(fn (Get $get): ?string => filled($get('archivo')) ? ImagenDePortada::url((string) $get('archivo')) : null)
            ->visible(fn (Get $get): bool => filled($get('archivo')))
            ->helperText('Para cambiarla, quite este afiche y agregue otro.');
    }

    private static function esEnlace(mixed $destino): bool
    {
        return $destino === DestinoDeNoticia::Enlace || $destino === DestinoDeNoticia::Enlace->value;
    }
}
