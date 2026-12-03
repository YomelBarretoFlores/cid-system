<?php

declare(strict_types=1);

namespace App\Shared\Auth\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

// Email may not reach students, so a forgotten password is changed at the CILN office after checking the identity document.
#[Layout('components.layouts.acceso')]
#[Title('Recuperar contraseña')]
final class SolicitarRestablecimiento extends Component
{
    public function render(): View
    {
        return view('auth.solicitar-restablecimiento');
    }
}
