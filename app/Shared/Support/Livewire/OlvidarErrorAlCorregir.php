<?php

declare(strict_types=1);

namespace App\Shared\Support\Livewire;

use Livewire\ComponentHook;

// A field keeps its validation message until the form is sent again; once the field gets a new value the message is stale. It is dropped (with those of its nested fields) before the value is applied, so a check the component runs on that change can still add a fresh one, and the next send validates again.
final class OlvidarErrorAlCorregir extends ComponentHook
{
    public function update(string $propertyName, string $fullPath, mixed $newValue): void
    {
        $errores = $this->component->getErrorBag();

        foreach (array_keys($errores->messages()) as $clave) {
            if ($clave === $fullPath || str_starts_with((string) $clave, $fullPath.'.')) {
                $errores->forget($clave);
            }
        }
    }
}
