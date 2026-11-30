<?php

declare(strict_types=1);

namespace App\Shared\Support\Livewire;

use Closure;
use Livewire\ComponentHook;

// A field keeps its validation message until the form is sent again; once the field gets a new value the message is stale, so it is dropped (with those of its nested fields) and the next send validates it again.
final class OlvidarErrorAlCorregir extends ComponentHook
{
    public function update(string $propertyName, string $fullPath, mixed $newValue): Closure
    {
        return function () use ($fullPath): void {
            $errores = $this->component->getErrorBag();

            foreach (array_keys($errores->messages()) as $clave) {
                if ($clave === $fullPath || str_starts_with((string) $clave, $fullPath.'.')) {
                    $errores->forget($clave);
                }
            }
        };
    }
}
