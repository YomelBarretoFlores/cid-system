<?php

declare(strict_types=1);

namespace App\Shared\Support\Filament;

use Filament\Forms\Components\Toggle;
use Illuminate\Database\Eloquent\Model;

// Catalogs always keep one active default: on the current default both switches are shown locked (and still submitted), instead of refused on save.
final class InterruptoresPorDefecto
{
    private const string AYUDA = 'Es el elemento por defecto: para cambiarlo, marca otro como por defecto.';

    public static function activo(Toggle $interruptor): Toggle
    {
        return self::bloquear($interruptor);
    }

    public static function porDefecto(Toggle $interruptor, ?string $ayuda = null): Toggle
    {
        return self::bloquear($interruptor)->helperText(fn (?Model $record): ?string => self::esPorDefecto($record) ? self::AYUDA : $ayuda);
    }

    private static function bloquear(Toggle $interruptor): Toggle
    {
        return $interruptor->disabled(fn (?Model $record): bool => self::esPorDefecto($record))->dehydrated();
    }

    private static function esPorDefecto(?Model $record): bool
    {
        return $record?->exists === true && $record->getOriginal('por_defecto') === true;
    }
}
