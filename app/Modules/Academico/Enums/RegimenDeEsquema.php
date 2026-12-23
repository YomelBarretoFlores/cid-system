<?php

declare(strict_types=1);

namespace App\Modules\Academico\Enums;

use App\Modules\Academico\Models\Grupo;

enum RegimenDeEsquema: string
{
    case Regular = 'regular';
    case Acelerado = 'acelerado';
    case Nivel = 'nivel';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Regular => 'Regular',
            self::Acelerado => 'Acelerado',
            self::Nivel => 'Nivel completo',
        };
    }

    public function esAcelerado(): bool
    {
        return $this === self::Acelerado;
    }

    public static function delGrupo(Grupo $grupo): self
    {
        return match (true) {
            $grupo->cubre_nivel => self::Nivel,
            $grupo->es_acelerado => self::Acelerado,
            default => self::Regular,
        };
    }
}
