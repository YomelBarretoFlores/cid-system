<x-portal.acceso titulo="Crear cuenta" descripcion="Si ya estás registrado en el CILN, usa el mismo correo que diste en la oficina.">
    <form wire:submit="registrarse" class="flex flex-col gap-5" novalidate>
        @error('registro')
            <x-portal.alerta tipo="error">{{ $message }}</x-portal.alerta>
        @enderror

        <fieldset class="grid gap-3 sm:grid-cols-[150px_minmax(0,1fr)]">
            <legend class="sr-only">Documento de identidad</legend>
            <x-portal.seleccion nombre="tipo_documento" etiqueta="Documento" :opciones="$tiposDeDocumento" />
            <x-portal.campo nombre="numero_documento" etiqueta="Número de documento" autocomplete="off" inputmode="text" required />
        </fieldset>

        <fieldset class="grid gap-3 sm:grid-cols-2">
            <legend class="sr-only">Datos personales</legend>
            <x-portal.campo nombre="apellido_paterno" etiqueta="Apellido paterno" autocomplete="family-name" required />
            <x-portal.campo nombre="apellido_materno" etiqueta="Apellido materno (opcional)" autocomplete="off" />
            <div class="sm:col-span-2">
                <x-portal.campo nombre="nombres" etiqueta="Nombres" autocomplete="given-name" required />
            </div>
            <x-portal.fecha nombre="fecha_nacimiento" etiqueta="Fecha de nacimiento" :max="now('America/Lima')->toDateString()" />
            <x-portal.campo nombre="celular" etiqueta="Celular" tipo="tel" autocomplete="tel" inputmode="tel" required />
        </fieldset>

        <fieldset class="grid gap-3 border-t border-separador pt-5 sm:grid-cols-2">
            <legend class="sr-only">Acceso</legend>
            <div class="sm:col-span-2">
                <x-portal.campo nombre="email" etiqueta="Correo" tipo="email" autocomplete="email" ayuda="Úsalo para ingresar y recuperar tu contraseña." required />
            </div>
            <x-portal.campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="new-password" required />
            <x-portal.campo nombre="password_confirmation" etiqueta="Repite la contraseña" tipo="password" autocomplete="new-password" required />
            <p class="-mt-1 text-[13px] text-terciario sm:col-span-2">Al menos 8 caracteres, con letras y números.</p>
        </fieldset>

        <div class="flex flex-col gap-1.5">
            <label class="flex items-start gap-2.5 text-[13.5px] leading-snug text-secundario">
                <input type="checkbox" wire:model="acepta_tratamiento" class="casilla mt-0.5"
                    @error('acepta_tratamiento') aria-invalid="true" aria-describedby="campo-acepta-tratamiento-error" @enderror>
                <span>{{ $consentimiento }}</span>
            </label>
            @error('acepta_tratamiento')
                <p id="campo-acepta-tratamiento-error" class="text-[13px] font-medium text-peligro">{{ $message }}</p>
            @enderror
        </div>

        <x-portal.boton accion="registrarse" class="w-full" tamano="grande">Crear mi cuenta</x-portal.boton>
    </form>

    <x-slot:pie>
        <span>¿Ya tienes cuenta?</span>
        <a href="{{ route('ingresar') }}" class="enlace font-semibold">Ingresar</a>
    </x-slot:pie>
</x-portal.acceso>
