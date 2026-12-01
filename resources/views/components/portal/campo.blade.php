@props(['nombre', 'etiqueta', 'tipo' => 'text', 'ayuda' => null])
@php
    $id = 'campo-'.str_replace(['.', '_'], '-', $nombre);
    $conError = $errors->has($nombre);
    $descripciones = collect([$ayuda ? "{$id}-ayuda" : null, $conError ? "{$id}-error" : null])->filter()->implode(' ');
@endphp
<x-portal.control :id="$id" :etiqueta="$etiqueta" :nombre="$nombre" :ayuda="$ayuda">
    @isset($junto)
        <x-slot:junto>{{ $junto }}</x-slot:junto>
    @endisset
    @if ($tipo === 'password')
        <div x-data="{ visible: false }" class="relative">
            <input id="{{ $id }}" type="password" x-bind:type="visible ? 'text' : 'password'" wire:model="{{ $nombre }}"
                @if ($conError) aria-invalid="true" @endif
                @if ($descripciones) aria-describedby="{{ $descripciones }}" @endif
                {{ $attributes->class('control pr-11') }}>
            <button type="button" x-on:click="visible = ! visible" x-bind:aria-pressed="visible" aria-controls="{{ $id }}"
                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-control text-apagado hover:text-tinta focus-visible:shadow-foco focus-visible:outline-none">
                <span class="sr-only" x-text="visible ? 'Ocultar la contraseña' : 'Mostrar la contraseña'">Mostrar la contraseña</span>
                <x-heroicon-o-eye aria-hidden="true" class="size-5" x-show="! visible" />
                <x-heroicon-o-eye-slash aria-hidden="true" class="size-5" x-show="visible" x-cloak />
            </button>
        </div>
    @else
        <input id="{{ $id }}" type="{{ $tipo }}" wire:model="{{ $nombre }}"
            @if ($conError) aria-invalid="true" @endif
            @if ($descripciones) aria-describedby="{{ $descripciones }}" @endif
            {{ $attributes->class('control') }}>
    @endif
</x-portal.control>
