<?php

declare(strict_types=1);

namespace App\Modules\Personas\Filament\Resources\Personas\Pages;

use App\Modules\Personas\Actions\CambiarContrasenaDeLaPersona;
use App\Modules\Personas\Actions\CrearCuentaDelPortal;
use App\Modules\Personas\Actions\DarDeBajaCuentaDelPortal;
use App\Modules\Personas\Actions\ReactivarCuentaDeLaPersona;
use App\Modules\Personas\Enums\PermisoPersona;
use App\Modules\Personas\Filament\Resources\Personas\PersonaResource;
use App\Modules\Personas\Models\Persona;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use App\Shared\Support\Filament\AccionDeNegocio;
use App\Shared\Support\Filament\CamposDeContrasenaDeOficina;
use App\Shared\Support\Filament\FichaDePersonaEnElPanel;
use App\Shared\Support\Filament\MotivoDeBaja;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

final class ViewPersona extends ViewRecord
{
    #[\Override]
    protected static string $resource = PersonaResource::class;

    public function getTitle(): string
    {
        return $this->persona()->nombre_completo;
    }

    public function getSubheading(): string
    {
        $persona = $this->persona();

        return "{$persona->tipoDeDocumento->nombre} {$persona->numero_documento} · {$persona->vinculo->nombre}";
    }

    protected function getHeaderActions(): array
    {
        return [
            ...app(FichaDePersonaEnElPanel::class)->atajos($this->persona()->id),
            EditAction::make(),
            ActionGroup::make($this->accionesDeLaCuenta())
                ->label('Cuenta del portal')
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }

    /**
     * @return list<Action>
     */
    private function accionesDeLaCuenta(): array
    {
        return [
            Action::make('crearCuentaDelPortal')
                ->label('Crear cuenta del portal')
                ->icon(Heroicon::OutlinedUserPlus)
                ->color('gray')
                ->visible(fn (Persona $record): bool => $record->user_id === null && $this->puedeGestionar())
                ->modalDescription('Verifica antes el documento de identidad de la persona. Su usuario será su número de documento.')
                ->schema(CamposDeContrasenaDeOficina::campos('a la persona'))
                ->action(function (Action $action, Persona $record, array $data): void {
                    try {
                        $cuenta = app(CrearCuentaDelPortal::class)($record->id, (string) $data['contrasena'], AccionDeNegocio::usuario());
                    } catch (ReglaDeNegocioIncumplida $error) {
                        AccionDeNegocio::notificarError($error);
                        $action->halt();

                        return;
                    }

                    Notification::make()->success()->title("Cuenta creada. Usuario: {$cuenta->usuario}")->send();
                }),
            Action::make('cambiarContrasena')
                ->label('Cambiar contraseña')
                ->icon(Heroicon::OutlinedKey)
                ->color('gray')
                ->visible(fn (Persona $record): bool => $record->user_id !== null && $this->puedeGestionar())
                ->modalDescription('Para quien olvidó su contraseña. Verifica antes su documento de identidad. Se cerrarán las sesiones que tenga abiertas.')
                ->schema(CamposDeContrasenaDeOficina::campos('a la persona'))
                ->action(fn (Action $action, Persona $record, array $data) => AccionDeNegocio::ejecutar(
                    $action,
                    fn (User $usuario) => app(CambiarContrasenaDeLaPersona::class)($record->id, (string) $data['contrasena'], $usuario),
                    'Contraseña cambiada',
                )),
            Action::make('darDeBajaLaCuenta')
                ->label('Dar de baja la cuenta')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('danger')
                ->visible(fn (Persona $record): bool => $this->puedeGestionar() && $this->cuentaActiva($record) === true)
                ->modalDescription('La persona ya no podrá ingresar al portal. No se borra nada y se puede reactivar después.')
                ->schema([MotivoDeBaja::campo()])
                ->action(fn (Action $action, Persona $record, array $data) => AccionDeNegocio::ejecutar(
                    $action,
                    fn (User $usuario) => app(DarDeBajaCuentaDelPortal::class)($record->id, (string) $data['motivo'], $usuario),
                    'Cuenta dada de baja',
                )),
            Action::make('reactivarLaCuenta')
                ->label('Reactivar la cuenta')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (Persona $record): bool => $this->puedeGestionar() && $this->cuentaActiva($record) === false)
                ->requiresConfirmation()
                ->modalDescription('La persona podrá volver a ingresar al portal con su cuenta.')
                ->action(fn (Action $action, Persona $record) => AccionDeNegocio::ejecutar(
                    $action,
                    fn (User $usuario) => app(ReactivarCuentaDeLaPersona::class)($record->id, $usuario),
                    'Cuenta reactivada',
                )),
        ];
    }

    private function persona(): Persona
    {
        $persona = $this->getRecord();

        return $persona instanceof Persona ? $persona : abort(404);
    }

    private function puedeGestionar(): bool
    {
        return auth()->user()?->can(PermisoPersona::Gestionar->value) === true;
    }

    // Null when the record has no portal account.
    private function cuentaActiva(Persona $persona): ?bool
    {
        $cuenta = $persona->user_id === null ? null : User::query()->find($persona->user_id, ['id', 'desactivado_en']);

        if ($cuenta === null) {
            return null;
        }

        return $cuenta->desactivado_en === null;
    }
}
