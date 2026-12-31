<?php

declare(strict_types=1);

namespace App\Modules\Academico\Enums;

use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;

enum EstadoPeriodo: string
{
    case Planificado = 'planificado';
    case MatriculaAbierta = 'matricula_abierta';
    case EnCurso = 'en_curso';
    case Cerrado = 'cerrado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Planificado => 'Planificado',
            self::MatriculaAbierta => 'Matrícula abierta',
            self::EnCurso => 'En curso',
            self::Cerrado => 'Cerrado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Planificado => 'gray',
            self::MatriculaAbierta => 'success',
            self::EnCurso => 'info',
            self::Cerrado => 'warning',
        };
    }

    /**
     * Students may join once classes started: the dates of the period, not its start, end the enrollment.
     *
     * @return list<self>
     */
    public static function conMatricula(): array
    {
        return [self::MatriculaAbierta, self::EnCurso];
    }

    public function siguiente(): ?self
    {
        return $this->destinosPermitidos()[0] ?? null;
    }

    public function puedeTransitarA(self $destino): bool
    {
        return in_array($destino, $this->destinosPermitidos(), true);
    }

    public function asegurarTransicionA(self $destino): void
    {
        if (! $this->puedeTransitarA($destino)) {
            throw new ReglaDeNegocioIncumplida("Un periodo {$this->etiqueta()} no puede pasar a {$destino->etiqueta()}.");
        }
    }

    /**
     * @return list<self>
     */
    private function destinosPermitidos(): array
    {
        return match ($this) {
            self::Planificado => [self::MatriculaAbierta],
            self::MatriculaAbierta => [self::EnCurso],
            // Back to enrollment only to undo an early start; CambiarEstadoPeriodo refuses it once a class was recorded.
            self::EnCurso => [self::Cerrado, self::MatriculaAbierta],
            self::Cerrado => [],
        };
    }
}
