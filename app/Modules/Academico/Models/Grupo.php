<?php

declare(strict_types=1);

namespace App\Modules\Academico\Models;

use App\Modules\Academico\Database\Factories\GrupoFactory;
use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Policies\GrupoPolicy;
use App\Shared\Support\Eloquent\RenuevaContenidoPublico;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property EstadoGrupo $estado
 * @property bool $cubre_nivel
 * @property string $modalidad
 * @property-read Modalidad $modalidadDeDictado
 * @property-read Periodo $periodo
 * @property-read Ciclo $ciclo
 * @property-read ?Ciclo $cicloHasta
 * @property-read Programa $programa
 */
#[Table('aca_grupos')]
#[RouteKey('ulid')]
#[Fillable([
    'periodo_id', 'ciclo_id', 'ciclo_hasta_id', 'programa_id', 'aula_id', 'codigo', 'modalidad', 'es_acelerado', 'cubre_nivel',
    'enlace_virtual', 'cupo_maximo', 'cupo_minimo', 'estado',
])]
#[UseFactory(GrupoFactory::class)]
#[UsePolicy(GrupoPolicy::class)]
final class Grupo extends Model
{
    /** @use HasFactory<GrupoFactory> */
    use HasFactory, HasUlids, RenuevaContenidoPublico;

    #[\Override]
    protected $attributes = [
        'matriculados' => 0,
        'estado' => 'programado',
        'es_acelerado' => false,
        'cubre_nivel' => false,
    ];

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    /**
     * @return BelongsTo<Periodo, $this>
     */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    /**
     * @return BelongsTo<Ciclo, $this>
     */
    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(Ciclo::class);
    }

    /**
     * @return BelongsTo<Ciclo, $this>
     */
    public function cicloHasta(): BelongsTo
    {
        return $this->belongsTo(Ciclo::class, 'ciclo_hasta_id');
    }

    /**
     * @return list<array{numero: int, nombre: string, horas: int}>|null the cycles of a whole-level group in study order; null for any other
     */
    public function ciclosDelNivel(): ?array
    {
        if (! $this->cubre_nivel || $this->cicloHasta === null) {
            return null;
        }

        return array_values(Ciclo::query()
            ->where(['idioma_id' => $this->ciclo->idioma_id, 'nivel' => $this->ciclo->nivel])
            ->whereBetween('numero', [$this->ciclo->numero, $this->cicloHasta->numero])
            // The first and last cycles stay covered even when one is deactivated later.
            ->where(fn (Builder $query): Builder => $query->where('activo', true)->orWhereIn('id', [$this->ciclo_id, $this->ciclo_hasta_id]))
            ->orderBy('numero')
            ->get()
            ->map(fn (Ciclo $ciclo): array => ['numero' => $ciclo->numero, 'nombre' => $ciclo->nombre, 'horas' => $ciclo->horas_lectivas])
            ->all());
    }

    /**
     * @return BelongsTo<Programa, $this>
     */
    public function programa(): BelongsTo
    {
        return $this->belongsTo(Programa::class);
    }

    /**
     * @return BelongsTo<Modalidad, $this>
     */
    public function modalidadDeDictado(): BelongsTo
    {
        return $this->belongsTo(Modalidad::class, 'modalidad', 'codigo');
    }

    /**
     * @return BelongsTo<Aula, $this>
     */
    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class);
    }

    /**
     * @return HasMany<Horario, $this>
     */
    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class)->orderBy('dia_semana')->orderBy('hora_inicio');
    }

    /**
     * Groups that study the cycle: as their first or last one, or in between when they cover the whole level.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function queCubren(Builder $query, Ciclo $ciclo): void
    {
        $query->where(fn (Builder $grupos): Builder => $grupos
            ->where('ciclo_id', $ciclo->id)
            ->orWhere('ciclo_hasta_id', $ciclo->id)
            ->orWhere(fn (Builder $deNivel): Builder => $deNivel
                ->where('cubre_nivel', true)
                ->whereHas('ciclo', fn (Builder $primero): Builder => $primero->where(['idioma_id' => $ciclo->idioma_id, 'nivel' => $ciclo->nivel])->where('numero', '<', $ciclo->numero))
                ->whereHas('cicloHasta', fn (Builder $ultimo): Builder => $ultimo->where('numero', '>', $ciclo->numero))));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function abiertosParaMatricula(Builder $query): void
    {
        $hoy = CarbonImmutable::today('America/Lima')->toDateString();

        $query->where('estado', EstadoGrupo::Abierto->value)
            ->whereHas('periodo', fn (Builder $periodo) => $periodo
                ->where('estado', EstadoPeriodo::MatriculaAbierta->value)
                ->conMatriculaEn($hoy));
    }

    /**
     * @return Attribute<int, never>
     */
    protected function vacantesDisponibles(): Attribute
    {
        return Attribute::get(fn (): int => $this->cupo_maximo - $this->matriculados);
    }

    protected function casts(): array
    {
        return [
            'estado' => EstadoGrupo::class,
            'es_acelerado' => 'boolean',
            'cubre_nivel' => 'boolean',
            'cupo_maximo' => 'integer',
            'cupo_minimo' => 'integer',
            'matriculados' => 'integer',
        ];
    }
}
