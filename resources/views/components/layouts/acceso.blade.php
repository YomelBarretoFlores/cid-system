@use('App\Shared\Ui\RecursoPublico')
{{-- ancho: 'angosto' for one-column forms, 'ancho' for registration. --}}
@props(['title' => null, 'ancho' => 'angosto'])
{{-- Sign-in, registration and password screens: the public website's header and footer around one quiet card, so leaving the home for the sign-in keeps the same look. --}}
<x-layouts.base :title="$title" :marco="false" data-acceso-institucional class="tema-publico flex flex-col bg-papel text-marino-900">
    <x-publico.cabecera />

    <div class="flex flex-1 flex-col items-center px-4 pt-10 pb-20 sm:px-6 sm:pt-14">
        <div @class(['flex w-full flex-col gap-7 rounded-tarjeta border border-marino-900/10 bg-white p-6 sm:p-9', $ancho === 'ancho' ? 'max-w-[560px]' : 'max-w-[420px]'])>
            <header class="flex items-center justify-center gap-3.5">
                <img src="{{ RecursoPublico::url('images/unasam/logo.png') }}" alt="Universidad Nacional Santiago Antúnez de Mayolo" width="900" height="264" class="h-auto w-[132px]">
                <span class="h-8 w-px bg-borde" aria-hidden="true"></span>
                <x-ciln.emblema class="w-[44px]" />
            </header>

            <main id="contenido" class="flex flex-col gap-5">
                @if (session('estado'))
                    <x-portal.alerta tipo="exito">{{ session('estado') }}</x-portal.alerta>
                @endif
                @if (session('error'))
                    <x-portal.alerta tipo="error">{{ session('error') }}</x-portal.alerta>
                @endif

                {{ $slot }}
            </main>
        </div>

    </div>

    <x-publico.pie :verificar="false" />
</x-layouts.base>
