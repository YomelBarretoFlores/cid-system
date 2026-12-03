<?php

declare(strict_types=1);

namespace App\Shared\Auth\Filament;

use App\Shared\Auth\Http\Middleware\ProtegerSesionDelPanel;
use App\Shared\Auth\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use SensitiveParameter;

final class IngresarAlPanel extends Login
{
    public function authenticate(): ?LoginResponse
    {
        $respuesta = parent::authenticate();

        if ($respuesta instanceof LoginResponse) {
            ProtegerSesionDelPanel::registrarActividad();
        }

        return $respuesta;
    }

    // Staff sign in with the DNI or with the email, the same rule as the portal.
    protected function getEmailFormComponent(): TextInput
    {
        return TextInput::make('email')->label('Correo o DNI')->required()->maxLength(255)->autocomplete('username')->autofocus();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $identificador = is_string($data['email'] ?? null) ? $data['email'] : '';
        $campo = str_contains($identificador, '@') ? 'email' : 'usuario';

        return [
            $campo => $campo === 'email' ? User::normalizarCorreo($identificador) : User::normalizarUsuario($identificador),
            'password' => $data['password'] ?? '',
        ];
    }

    // A remembered session would come back without the second factor, so the panel never offers it.
    protected function getRememberFormComponent(): Component
    {
        return parent::getRememberFormComponent()->hidden();
    }
}
