<?php

declare(strict_types=1);

namespace App\Modules\Matricula\Models;

use App\Modules\Matricula\Database\Factories\SolicitudClasificacionFactory;
use App\Modules\Matricula\Enums\EstadoSolicitudClasificacion;
use App\Modules\Matricula\Policies\SolicitudClasificacionPolicy;
use App\Shared\Auth\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property EstadoSolicitudClasificacion $estado
 * @property CarbonImmutable $vence_en
 * @property CarbonImmutable|null $fecha_examen
 * @property ?CarbonImmutable $examen_en
 * @property ?int $examen_docente_id
 * @property ?string $examen_docente
 * @property ?string $examen_registro
 * @property CarbonImmutable $created_at
 * @property int $persona_id
 * @property int $idioma_id
 * @property ?int $pago_id
 * @property ?int $ciclo_asignado_id
 * @property ?int $puntaje_maximo
 * @property ?CarbonImmutable $evaluado_en
 * @property ?CarbonImmutable $corregido_en
 */
#[Table('mat_solicitudes_clasificacion')]
#[RouteKey('ulid')]
#[Fillable([
    'persona_id', 'idioma_id', 'pago_id', 'estado', 'vence_en', 'fecha_examen', 'puntaje', 'puntaje_maximo',
    'ciclo_asignado_id', 'evaluado_por', 'evaluado_en', 'observaciones', 'corregido_por', 'corregido_en', 'motivo_correccion',
    'examen_en', 'examen_docente_id', 'examen_docente', 'examen_registro',
])]
#[UseFactory(SolicitudClasificacionFactory::class)]
#[UsePolicy(SolicitudClasificacionPolicy::class)]
final class SolicitudClasificacion extends Model
{
    /** @use HasFactory<SolicitudClasificacionFactory> */
    use HasFactory, HasUlids;

    #[\Override]
    protected $attributes = [
        'estado' => 'pendiente_evaluacion',
    ];

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function evaluador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluado_por');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corregido_por');
    }

    protected function casts(): array
    {
        return [
            'estado' => EstadoSolicitudClasificacion::class,
            'vence_en' => 'date',
            'fecha_examen' => 'date',
            'examen_en' => 'immutable_datetime',
            'puntaje' => 'decimal:2',
            'puntaje_maximo' => 'integer',
            'evaluado_en' => 'datetime',
            'corregido_en' => 'datetime',
        ];
    }
}
