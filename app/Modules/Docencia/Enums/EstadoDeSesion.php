<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Enums;

enum EstadoDeSesion: string
{
    case Presente = 'presente';
    case Ausente = 'ausente';
    case NoDictada = 'no_dictada';
    case Pendiente = 'pendiente';

    public function sigla(): string
    {
        return match ($this) {
            self::Presente => 'P',
            self::Ausente => 'A',
            self::NoDictada => 'ND',
            self::Pendiente => '—',
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Presente => 'Presente',
            self::Ausente => 'Ausente',
            self::NoDictada => 'Clase no dictada',
            self::Pendiente => 'Por dictar',
        };
    }

    public static function de(EstadoAsistencia $efectivo): self
    {
        return $efectivo === EstadoAsistencia::Presente ? self::Presente : self::Ausente;
    }
}
