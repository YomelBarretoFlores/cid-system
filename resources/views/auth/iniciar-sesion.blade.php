<x-portal.acceso titulo="Ingresar">
    <form wire:submit="ingresar" class="flex flex-col gap-4" novalidate>
        <x-portal.campo nombre="email" etiqueta="Usuario o correo" autocomplete="username" placeholder="Tu DNI o tu correo" required autofocus />
        <x-portal.campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="current-password" required>
            <x-slot:junto><a href="{{ route('password.request') }}" class="enlace">¿Olvidaste tu contraseña?</a></x-slot:junto>
        </x-portal.campo>

        <label class="flex items-center gap-2 text-[14px] text-secundario">
            <input type="checkbox" wire:model="recordar" class="casilla">
            Mantener la sesión iniciada
        </label>

        <x-portal.boton accion="ingresar" class="mt-1 w-full" tamano="grande">Ingresar</x-portal.boton>
    </form>

    <x-slot:pie>
        <span class="basis-full">¿No tienes cuenta? <a href="{{ route('estudiante.registro') }}" class="enlace font-semibold">Crear cuenta</a></span>
        <span class="mt-3 basis-full border-t border-separador pt-4 text-[13px] text-apagado">¿Eres personal del CILN? <a href="{{ route('filament.admin.auth.login') }}" class="enlace">Panel administrativo</a> · <a href="{{ route('privacidad') }}" class="enlace">Privacidad</a></span>
    </x-slot:pie>
</x-portal.acceso>
