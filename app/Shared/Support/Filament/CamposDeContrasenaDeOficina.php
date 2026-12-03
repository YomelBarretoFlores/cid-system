<?php

declare(strict_types=1);

namespace App\Shared\Support\Filament;

use App\Shared\Auth\Support\ContrasenaDeOficina;
use Filament\Forms\Components\TextInput;

// The password staff type at the office for a teacher or a student account.
final class CamposDeContrasenaDeOficina
{
    /**
     * @return list<TextInput>
     */
    public static function campos(string $destinatario): array
    {
        return [
            TextInput::make('contrasena')->label('Contraseña')->password()->revealable()->required()
                ->rules(ContrasenaDeOficina::reglas())
                ->helperText("Al menos 8 caracteres, con letras y números. Entrégala {$destinatario} por escrito."),
            TextInput::make('contrasena_confirmation')->label('Repite la contraseña')->password()->revealable()->required(),
        ];
    }
}
