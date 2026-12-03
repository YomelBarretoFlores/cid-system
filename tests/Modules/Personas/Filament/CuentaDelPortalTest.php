<?php

declare(strict_types=1);

use App\Modules\Personas\Actions\CambiarContrasenaDeLaPersona;
use App\Modules\Personas\Actions\CrearCuentaDelPortal;
use App\Modules\Personas\Enums\PermisoPersona;
use App\Modules\Personas\Filament\Resources\Personas\Pages\ViewPersona;
use App\Modules\Personas\Models\Persona;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

const CLAVE_DE_OFICINA = ['contrasena' => 'clave-nueva1', 'contrasena_confirmation' => 'clave-nueva1'];

beforeEach(function (): void {
    Notification::fake();
    $this->personal = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, PermisoPersona::Ver->value, PermisoPersona::Gestionar->value]);
});

it('creates the portal account at the office with the document number as username and the password staff give, with no email needed', function (): void {
    $persona = Persona::factory()->create(['numero_documento' => '41234567', 'correo' => null]);

    Livewire::actingAs($this->personal)->test(ViewPersona::class, ['record' => $persona->getRouteKey()])
        ->callAction('crearCuentaDelPortal', CLAVE_DE_OFICINA)
        ->assertHasNoActionErrors()
        ->assertNotified('Cuenta creada. Usuario: 41234567');

    $cuenta = User::query()->where('usuario', '41234567')->sole();
    expect($persona->refresh()->user_id)->toBe($cuenta->id)
        ->and($cuenta->email)->toBeNull()
        ->and(Hash::check('clave-nueva1', $cuenta->password))->toBeTrue();
    Notification::assertNothingSent();
});

it('leaves the enablement of the record as it was: only a validated payment enables an account', function (?string $habilitadaEn): void {
    $persona = Persona::factory()->create(['habilitada_en' => $habilitadaEn]);

    app(CrearCuentaDelPortal::class)($persona->id, 'clave-nueva1', $this->personal);

    expect($persona->refresh()->user_id)->not->toBeNull()
        ->and($persona->habilitada_en?->toDateTimeString())->toBe($habilitadaEn);
})->with(['enabled record' => '2026-03-01 09:00:00', 'record not enabled yet' => null]);

it('offers creating the account only to a record without one, and changing the password only to a record with one', function (): void {
    $sinCuenta = Persona::factory()->create();
    $conCuenta = Persona::factory()->create(['user_id' => User::factory()->create()->id]);

    Livewire::actingAs($this->personal)->test(ViewPersona::class, ['record' => $sinCuenta->getRouteKey()])
        ->assertActionVisible('crearCuentaDelPortal')
        ->assertActionHidden('cambiarContrasena');
    Livewire::actingAs($this->personal)->test(ViewPersona::class, ['record' => $conCuenta->getRouteKey()])
        ->assertActionHidden('crearCuentaDelPortal')
        ->assertActionVisible('cambiarContrasena');
});

it('refuses a record that already has an account or a weak password, creating nothing', function (array $persona, string $contrasena, string $mensaje): void {
    $registro = Persona::factory()->create($persona);
    $antes = User::query()->count();

    expect(fn () => app(CrearCuentaDelPortal::class)($registro->id, $contrasena, $this->personal))->toThrow(ReglaDeNegocioIncumplida::class, $mensaje)
        ->and(User::query()->count())->toBe($antes);
})->with([
    'already has an account' => [['user_id' => fn (): int => User::factory()->create()->id], 'clave-nueva1', 'Esta persona ya tiene una cuenta del portal.'],
    'weak password' => [[], 'corta', 'La contraseña debe tener al menos 8 caracteres, con letras y números.'],
]);

it('changes the password of a student who forgot it, so the old one no longer works', function (): void {
    $cuenta = User::factory()->create(['usuario' => '41234567', 'email' => null]);
    $persona = Persona::factory()->create(['user_id' => $cuenta->id]);

    Livewire::actingAs($this->personal)->test(ViewPersona::class, ['record' => $persona->getRouteKey()])
        ->callAction('cambiarContrasena', CLAVE_DE_OFICINA)
        ->assertHasNoActionErrors()
        ->assertNotified('Contraseña cambiada');

    $cuenta->refresh();
    expect(Hash::check('clave-nueva1', $cuenta->password))->toBeTrue()
        ->and(Hash::check('password', $cuenta->password))->toBeFalse();
});

it('refuses changing the password of a staff account from the record', function (): void {
    $cuenta = User::factory()->create()->givePermissionTo(User::ADMIN_PANEL_PERMISSION);
    $persona = Persona::factory()->create(['user_id' => $cuenta->id]);

    expect(fn () => app(CambiarContrasenaDeLaPersona::class)($persona->id, 'clave-nueva1', $this->personal))
        ->toThrow(ReglaDeNegocioIncumplida::class, 'Es una cuenta del personal: gestiónala desde Usuarios del personal.')
        ->and(Hash::check('password', $cuenta->refresh()->password))->toBeTrue();
});

it('lets only staff who manage people create the account or change its password', function (): void {
    $lector = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, PermisoPersona::Ver->value]);
    $sinCuenta = Persona::factory()->create();
    $conCuenta = Persona::factory()->create(['user_id' => User::factory()->create()->id]);

    expect(fn () => app(CrearCuentaDelPortal::class)($sinCuenta->id, 'clave-nueva1', $lector))->toThrow(AuthorizationException::class)
        ->and(fn () => app(CambiarContrasenaDeLaPersona::class)($conCuenta->id, 'clave-nueva1', $lector))->toThrow(AuthorizationException::class);
    Livewire::actingAs($lector)->test(ViewPersona::class, ['record' => $sinCuenta->getRouteKey()])->assertActionHidden('crearCuentaDelPortal');
    Livewire::actingAs($lector)->test(ViewPersona::class, ['record' => $conCuenta->getRouteKey()])->assertActionHidden('cambiarContrasena');
    expect($sinCuenta->refresh()->user_id)->toBeNull();
});
