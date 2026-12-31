<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Models;

use App\Modules\Tramites\Enums\DestinoDeNoticia;
use App\Modules\Tramites\Enums\EstadoDeNoticia;
use App\Modules\Tramites\Policies\NoticiaPolicy;
use App\Shared\Support\Eloquent\RenuevaContenidoPublico;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $codigo
 * @property string $titulo
 * @property string $detalle
 * @property CarbonImmutable $publicar_desde
 * @property CarbonImmutable|null $publicar_hasta
 * @property bool $activa
 * @property list<array{archivo: string, miniatura: string, ancho: int, alto: int, descripcion: string}> $afiches
 * @property DestinoDeNoticia|null $destino
 * @property string|null $enlace
 * @property string|null $accion
 */
#[Table('tra_noticias')]
#[Fillable(['codigo', 'titulo', 'detalle', 'publicar_desde', 'publicar_hasta', 'activa', 'afiches', 'destino', 'enlace', 'accion'])]
#[UsePolicy(NoticiaPolicy::class)]
final class Noticia extends Model
{
    use RenuevaContenidoPublico;

    #[\Override]
    protected $attributes = ['activa' => true, 'afiches' => '[]'];

    public function estado(): EstadoDeNoticia
    {
        return EstadoDeNoticia::en(CarbonImmutable::now('America/Lima')->toDateString(), $this->publicar_desde->toDateString(), $this->publicar_hasta?->toDateString(), $this->activa);
    }

    public function direccion(): string
    {
        return rtrim(route('portada'), '/').'/#'.$this->codigo;
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function publicadas(Builder $query, string $dia): void
    {
        $query->where('activa', true)->where('publicar_desde', '<=', $dia)
            ->where(fn (Builder $vigencia) => $vigencia->whereNull('publicar_hasta')->orWhere('publicar_hasta', '>=', $dia))
            ->orderByDesc('publicar_desde')->orderByDesc('id');
    }

    protected function casts(): array
    {
        return [
            'publicar_desde' => 'immutable_date',
            'publicar_hasta' => 'immutable_date',
            'activa' => 'boolean',
            'afiches' => 'array',
            'destino' => DestinoDeNoticia::class,
        ];
    }
}
