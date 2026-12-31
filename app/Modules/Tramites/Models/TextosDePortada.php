<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Models;

use App\Modules\Tramites\Data\DatosDelCentro;
use App\Shared\Support\Eloquent\RenuevaContenidoPublico;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nosotros
 * @property list<array{titulo: string, detalle: string}> $pasos_matricula
 * @property list<array{titulo: string, detalle: string}> $pasos_clasificacion
 * @property list<array{nombre: string, descripcion: string, logro: string}> $niveles
 * @property list<array{pregunta: string, respuesta: string}> $preguntas
 * @property string|null $foto_portada
 * @property string $subtitulo
 * @property string $boton_principal
 * @property string $boton_secundario
 * @property array<string, array{etiqueta: string, titulo: string, introduccion: string|null, visible: bool}> $secciones
 * @property string $pie
 * @property string|null $correo
 * @property string|null $horario_atencion
 * @property list<array{etiqueta: string, url: string}> $redes
 * @property list<Programa>|null $programas
 * @property string|null $nota_programas
 * @property string|null $whatsapp
 * @property string|null $lugar_de_pago
 * @property list<TramiteExplicado>|null $tramites
 * @property string|null $fut
 * @property list<IdiomaAnunciado>|null $idiomas
 *
 * @phpstan-import-type Programa from DatosDelCentro
 * @phpstan-import-type TramiteExplicado from DatosDelCentro
 * @phpstan-import-type IdiomaAnunciado from DatosDelCentro
 */
#[Table('tra_textos_portada')]
#[Fillable(['nosotros', 'pasos_matricula', 'pasos_clasificacion', 'niveles', 'preguntas', 'foto_portada', 'subtitulo', 'boton_principal', 'boton_secundario', 'secciones', 'pie', 'correo', 'horario_atencion', 'redes', 'programas', 'nota_programas', 'whatsapp', 'lugar_de_pago', 'tramites', 'fut', 'idiomas'])]
#[WithoutIncrementing]
final class TextosDePortada extends Model
{
    use RenuevaContenidoPublico;

    public const int FILA = 1;

    protected function casts(): array
    {
        return [
            'pasos_matricula' => 'array',
            'pasos_clasificacion' => 'array',
            'niveles' => 'array',
            'preguntas' => 'array',
            'secciones' => 'array',
            'redes' => 'array',
            'programas' => 'array',
            'tramites' => 'array',
            'idiomas' => 'array',
        ];
    }
}
