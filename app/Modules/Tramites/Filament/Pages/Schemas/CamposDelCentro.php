<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Filament\Pages\Schemas;

use App\Modules\Tramites\Data\DatosDelCentro;
use App\Modules\Tramites\Support\FotoDePortada;
use App\Modules\Tramites\Support\FutDePortada;
use App\Modules\Tramites\Support\ImagenDePortada;
use App\Modules\Tramites\Support\LimpiezaDeDatosDelCentro;
use App\Modules\Tramites\Support\LugaresDelGlobo;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

// The form fields of what the center announces: programs, contact, procedures and languages.
final class CamposDelCentro
{
    /**
     * @return array<string, mixed>
     */
    public static function estado(DatosDelCentro $centro): array
    {
        return [
            'programas' => $centro->programas,
            'nota_programas' => $centro->notaDeProgramas,
            'whatsapp' => $centro->whatsapp,
            'lugar_de_pago' => $centro->lugarDePago,
            'tramites' => array_map(fn (array $tramite): array => [...$tramite, 'requisitos' => implode("\n", $tramite['requisitos'])], $centro->tramites),
            'fut' => $centro->fut,
            'idiomas' => $centro->idiomas,
        ];
    }

    /**
     * @return list<Component>
     */
    public static function programas(): array
    {
        return [
            self::lista('programas', 'Programas', 'Agregar programa', LimpiezaDeDatosDelCentro::MAXIMO_DE_PROGRAMAS)->columns(2)
                ->helperText('Los programas que vienen con el sistema dejan de mostrarse cuando se registran tarifas en Pagos; los que usted edite se muestran siempre que la sección esté visible.')
                ->schema([
                    TextInput::make('nombre')->label('Programa')->required()->maxLength(80),
                    DatePicker::make('inicio')->label('Inicio de clases')->helperText('Pasado ese día se lee «Todos los meses». Sin fecha: «Consulte la próxima apertura».'),
                    TextInput::make('para')->label('Descripción')->required()->maxLength(200)->columnSpanFull(),
                    TextInput::make('dias')->label('Días')->required()->maxLength(100),
                    TextInput::make('horario')->label('Horario')->required()->maxLength(100),
                    TextInput::make('duracion')->label('Duración del nivel')->required()->maxLength(60),
                    TextInput::make('modalidad')->label('Modalidad')->required()->maxLength(60),
                    self::monto('matricula', 'Matrícula'),
                    self::monto('pension', 'Pensión mensual')->helperText('La página suma la matrícula y la pensión como total del primer mes.'),
                ]),
            Textarea::make('nota_programas')->label('Nota al pie de los programas')->required()->maxLength(400)->rows(2),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function tramites(): array
    {
        return [
            Textarea::make('lugar_de_pago')->label('Dónde se paga')->required()->maxLength(250)->rows(2)->helperText('Se lee en Trámites y en Costos.'),
            FileUpload::make('fut')->label('FUT (PDF)')->disk(FotoDePortada::DISCO)->acceptedFileTypes(array_keys(FutDePortada::EXTENSIONES))->maxSize(FutDePortada::MAXIMO_KB)
                ->storeFiles(false)->downloadable()
                ->helperText('Hasta '.(FutDePortada::MAXIMO_KB / 1024).' MB. Sin archivo se ofrece el FUT incluido en el sistema.'),
            self::lista('tramites', 'Trámites', 'Agregar trámite', LimpiezaDeDatosDelCentro::MAXIMO_DE_TRAMITES)->columns(2)
                ->helperText('Es la explicación que lee el público. Los trámites en línea y sus cobros se configuran en Tipos de trámite y en Pagos.')
                ->schema([
                    TextInput::make('nombre')->label('Trámite')->required()->maxLength(100),
                    TextInput::make('grupo')->label('Grupo')->required()->maxLength(60)->helperText('Los trámites con el mismo grupo se muestran juntos.'),
                    TextInput::make('para')->label('Descripción')->required()->maxLength(250)->columnSpanFull(),
                    Textarea::make('requisitos')->label('Requisitos, uno por línea')->required()->rows(5),
                    Textarea::make('costo')->label('Costo')->required()->maxLength(150)->rows(2)->helperText('Separe varios costos con « · ».'),
                    TextInput::make('aviso')->label('Aviso')->maxLength(300)->columnSpanFull(),
                ]),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function idiomas(): array
    {
        return [
            self::lista('idiomas', 'Idiomas que se anuncian', 'Agregar idioma', LimpiezaDeDatosDelCentro::MAXIMO_DE_IDIOMAS)->columns(3)
                ->helperText('Los grupos y tarifas de cada idioma salen del catálogo de idiomas.')
                ->schema([
                    Hidden::make('foto'),
                    TextInput::make('nombre')->label('Idioma')->required()->maxLength(60),
                    TextInput::make('saludo')->label('Saludo')->required()->maxLength(40),
                    Select::make('lugar')->label('Lugar en el globo')->options(LugaresDelGlobo::opciones())->searchable()->required(),
                    self::ciclos(0, 'Ciclos del nivel básico'),
                    self::ciclos(1, 'Ciclos del nivel intermedio'),
                    self::ciclos(2, 'Ciclos del nivel avanzado'),
                    ImageEntry::make('vista')->label('Foto actual')->imageHeight(120)->visible(fn (Get $get): bool => filled($get('foto')))
                        ->state(fn (Get $get): ?string => filled($get('foto')) ? ImagenDePortada::url((string) $get('foto')) : null),
                    FileUpload::make('foto_nueva')->label('Cambiar la foto (JPG, PNG o WebP)')->image()->disk(FotoDePortada::DISCO)
                        ->acceptedFileTypes(array_keys(FotoDePortada::EXTENSIONES))->maxSize(ImagenDePortada::MAXIMO_KB)->storeFiles(false)->columnSpan(2)
                        ->helperText('Vertical, de hasta '.(ImagenDePortada::MAXIMO_KB / 1024).' MB.'),
                ]),
        ];
    }

    public static function whatsapp(): TextInput
    {
        return TextInput::make('whatsapp')->label('WhatsApp de informes')->required()->tel()->maxLength(15)->helperText('9 dígitos. Cambia en toda la página, también en los botones de las noticias.');
    }

    private static function lista(string $nombre, string $etiqueta, string $agregar, int $maximo): Repeater
    {
        return Repeater::make($nombre)->label($etiqueta)->reorderable()->collapsible()->collapsed()->minItems(1)->maxItems($maximo)->addActionLabel($agregar)
            ->itemLabel(fn (array $state): string => is_string($state['nombre'] ?? null) && $state['nombre'] !== '' ? $state['nombre'] : 'Nuevo');
    }

    private static function monto(string $campo, string $etiqueta): TextInput
    {
        return TextInput::make($campo)->label($etiqueta)->prefix('S/')->numeric()->minValue(0)->maxValue(99999.99)->step('0.01')->required();
    }

    private static function ciclos(int $nivel, string $etiqueta): TextInput
    {
        return TextInput::make("ciclos.{$nivel}")->label($etiqueta)->integer()->minValue(1)->maxValue(24);
    }
}
