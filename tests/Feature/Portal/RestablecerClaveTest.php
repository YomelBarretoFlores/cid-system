<?php

declare(strict_types=1);

use App\Shared\Auth\Livewire\RestablecerClave;
use App\Shared\Auth\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

beforeEach(fn () => Notification::fake());

it('sends whoever forgot the password to the CILN office instead of emailing a link', function (): void {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Acércate a la oficina del CILN con tu documento de identidad')
        ->assertDontSee('Enviar enlace');

    Notification::assertNothingSent();
});

it('sets the new password with a valid token and returns to the login', function (): void {
    $user = User::factory()->create(['email' => 'ana@correo.test']);
    $token = Password::createToken($user);

    Livewire::test(RestablecerClave::class, ['token' => $token])
        ->set('email', 'ana@correo.test')
        ->set('password', 'nueva-clave9')
        ->set('password_confirmation', 'nueva-clave9')
        ->call('restablecer')
        ->assertHasNoErrors()
        ->assertRedirect(route('ingresar'));

    expect(Hash::check('nueva-clave9', $user->refresh()->password))->toBeTrue()
        ->and(session('estado'))->toBe('Tu contraseña quedó guardada. Ya puedes ingresar.');
});

it('refuses an invalid token and keeps the old password', function (): void {
    $user = User::factory()->create(['email' => 'ana@correo.test']);

    Livewire::test(RestablecerClave::class, ['token' => 'token-falso'])
        ->set('email', 'ana@correo.test')
        ->set('password', 'nueva-clave9')
        ->set('password_confirmation', 'nueva-clave9')
        ->call('restablecer')
        ->assertHasErrors(['email' => 'El enlace no es válido o ya venció. Solicita uno nuevo.']);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

it('requires a password of at least 8 characters and nothing else', function (string $clave, ?string $mensaje): void {
    $user = User::factory()->create();

    Livewire::test(RestablecerClave::class, ['token' => Password::createToken($user)])
        ->set('email', $user->email)
        ->set('password', $clave)
        ->set('password_confirmation', $clave)
        ->call('restablecer')
        ->tap(fn ($prueba) => $mensaje === null ? $prueba->assertHasNoErrors('password') : $prueba->assertHasErrors(['password' => $mensaje]));
})->with([
    'too short' => ['abc12', 'La contraseña debe tener al menos 8 caracteres.'],
    'only letters' => ['solo-letras', null],
    'only numbers' => ['12345678', null],
]);
