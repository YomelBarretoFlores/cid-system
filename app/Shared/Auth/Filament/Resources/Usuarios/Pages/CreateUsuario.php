<?php

declare(strict_types=1);

namespace App\Shared\Auth\Filament\Resources\Usuarios\Pages;

use App\Shared\Auth\Actions\GuardarUsuarioDelPersonal;
use App\Shared\Auth\Filament\Resources\Usuarios\FormularioDeUsuario;
use App\Shared\Auth\Filament\Resources\Usuarios\UsuarioResource;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use App\Shared\Support\Filament\AccionDeNegocio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateUsuario extends CreateRecord
{
    #[\Override]
    protected static string $resource = UsuarioResource::class;

    #[\Override]
    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            $usuario = app(GuardarUsuarioDelPersonal::class)(FormularioDeUsuario::datos($data, is_string($data['email'] ?? null) ? $data['email'] : null), AccionDeNegocio::usuario());
            $this->ingresaCon = $usuario->usuario ?? $usuario->email;

            return $usuario;
        } catch (ReglaDeNegocioIncumplida $error) {
            AccionDeNegocio::detener($error);
        }
    }

    private ?string $ingresaCon = null;

    protected function getCreatedNotification(): Notification
    {
        return Notification::make()->success()->title("Usuario creado. Ingresa con: {$this->ingresaCon}");
    }

    protected function getRedirectUrl(): string
    {
        return UsuarioResource::getUrl('index');
    }
}
