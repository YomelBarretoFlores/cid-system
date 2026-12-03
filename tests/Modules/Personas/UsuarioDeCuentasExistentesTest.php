<?php

declare(strict_types=1);

use App\Modules\Personas\Models\Persona;
use App\Shared\Auth\Models\User;

function migracionDelUsuarioPorDocumento(): object
{
    return require base_path('app/Modules/Personas/Database/Migrations/2026_12_09_100000_give_portal_accounts_their_document_as_username.php');
}

it('gives the existing portal accounts their document number as username, so they sign in without the email', function (): void {
    $cuenta = User::factory()->create(['email' => 'rosa@correo.test', 'usuario' => null]);
    Persona::factory()->create(['numero_documento' => '41234567', 'user_id' => $cuenta->id]);

    migracionDelUsuarioPorDocumento()->up();

    expect($cuenta->refresh()->usuario)->toBe('41234567')
        ->and($cuenta->email)->toBe('rosa@correo.test');
});

it('leaves an account as it was when another account already uses that document as username, or it already has one', function (): void {
    User::factory()->create(['usuario' => '41234567']);
    $repetida = User::factory()->create(['usuario' => null]);
    Persona::factory()->create(['numero_documento' => '41234567', 'tipo_documento' => 'ce', 'user_id' => $repetida->id]);
    $conUsuario = User::factory()->create(['usuario' => 'PROPIO']);
    Persona::factory()->create(['numero_documento' => '42345678', 'user_id' => $conUsuario->id]);

    migracionDelUsuarioPorDocumento()->up();

    expect($repetida->refresh()->usuario)->toBeNull()
        ->and($conUsuario->refresh()->usuario)->toBe('PROPIO');
});
