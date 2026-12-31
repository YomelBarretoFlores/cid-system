<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Policies;

use App\Modules\Tramites\Actions\GuardarNoticia;
use App\Shared\Auth\Models\User;
use App\Shared\Auth\Policies\DeniegaLoNoConcedido;

final class NoticiaPolicy
{
    use DeniegaLoNoConcedido;

    public function viewAny(User $user): bool
    {
        return GuardarNoticia::puedeGuardar($user);
    }

    public function view(User $user): bool
    {
        return GuardarNoticia::puedeGuardar($user);
    }

    public function create(User $user): bool
    {
        return GuardarNoticia::puedeGuardar($user);
    }

    public function update(User $user): bool
    {
        return GuardarNoticia::puedeGuardar($user);
    }
}
