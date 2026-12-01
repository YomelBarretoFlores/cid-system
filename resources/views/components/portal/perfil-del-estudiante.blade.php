@props(['ficha', 'lateral' => true, 'esDocente' => false, 'datosEnMovil' => true])
{{-- SGA profile: one sheet with the photo and name on top, personal data on the left, the page content in the centre and, when given, documents on the right. --}}
<div @class(['grid items-start gap-2 sm:gap-3.5', '2xl:grid-cols-[minmax(0,1fr)_300px]' => isset($aside)])>
    <section aria-labelledby="titulo-perfil" class="flex min-w-0 flex-col gap-5 rounded-tarjeta bg-tarjeta p-4 sm:gap-7 sm:px-8 sm:py-8">
        <header class="flex flex-wrap items-center gap-4 sm:flex-nowrap sm:gap-5">
            <x-portal.avatar :nombre="strtok($ficha->nombres, ' ').' '.strtok($ficha->nombreCompleto, ' ')"
                :foto="$ficha->versionDeFoto === null ? null : route('estudiante.perfil.foto.ver', ['v' => $ficha->versionDeFoto])" class="size-14 text-[18px] ring-4 sm:size-[120px] sm:text-[34px]" />
            <div class="flex min-w-0 flex-1 flex-col gap-1">
                <h1 id="titulo-perfil" class="text-[clamp(17px,2.2vw,27px)] leading-tight font-semibold text-balance">{{ mb_strtoupper(str_replace(',', '', $ficha->nombreCompleto)) }}</h1>
                <span class="text-[14px] text-apagado">{{ $ficha->documento }}</span>
                <span class="mt-2 text-[14px] font-medium tracking-[0.02em] text-secundario uppercase max-sm:hidden">Centro de Idiomas y Lenguas Nativas</span>
                <span class="text-[12.5px] text-apagado max-sm:hidden">— Universidad Nacional Santiago Antúnez de Mayolo</span>
            </div>
            @isset($acciones)
                <div class="flex basis-full flex-wrap gap-2 sm:basis-auto sm:self-start">{{ $acciones }}</div>
            @endisset
        </header>

        @if ($lateral)
            <div class="grid items-start gap-7 xl:grid-cols-[230px_minmax(0,1fr)]">
                <div @class(['flex min-w-0 flex-col gap-7', 'max-xl:hidden' => ! $datosEnMovil])>
                    <section aria-labelledby="titulo-datos" class="flex flex-col gap-3">
                        <h2 id="titulo-datos" class="text-[15.5px] font-semibold">Datos personales</h2>
                        <dl class="flex flex-col gap-2.5 text-[13.5px] text-secundario">
                            @foreach ([['Documento', $ficha->documento, 'heroicon-o-identification'], ['Correo', $ficha->correo, 'heroicon-o-envelope'], ['Celular', $ficha->celular, 'heroicon-o-device-phone-mobile'], ['Dirección', $ficha->direccion, 'heroicon-o-map-pin'], ['Fecha de nacimiento', $ficha->fechaNacimiento, 'heroicon-o-cake']] as [$etiqueta, $valor, $icono])
                                <div class="flex items-start gap-2.5">
                                    <dt class="shrink-0 pt-px text-apagado"><x-dynamic-component :component="$icono" aria-hidden="true" class="size-[18px]" /><span class="sr-only">{{ $etiqueta }}</span></dt>
                                    <dd @class(['min-w-0', 'truncate' => $etiqueta === 'Correo', 'break-words' => $etiqueta !== 'Correo']) @if ($etiqueta === 'Correo') title="{{ $valor }}" @endif>{{ $valor ?? 'Sin registrar' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                    <section aria-labelledby="titulo-estado" class="flex flex-col gap-3">
                        <h2 id="titulo-estado" class="text-[15.5px] font-semibold">Estado</h2>
                        <div class="flex flex-wrap gap-1.5">
                            <x-portal.insignia color="success">Activo</x-portal.insignia>
                            @if ($ficha->vinculo)
                                <x-portal.insignia color="info">{{ $ficha->vinculo }}</x-portal.insignia>
                            @endif
                            @if ($esDocente)
                                <x-portal.insignia>Docente</x-portal.insignia>
                            @endif
                        </div>
                        @if ($esDocente)
                            <p class="text-[13.5px] text-secundario">Registra la asistencia y las notas parciales de tus grupos.</p>
                            <a href="{{ route('filament.docente.pages.mis-grupos') }}" class="enlace text-[14px]">Ir a mis grupos</a>
                        @endif
                    </section>
                </div>
                <div class="flex min-w-0 flex-col gap-5">{{ $slot }}</div>
            </div>
        @else
            {{ $slot }}
        @endif
    </section>

    @isset($aside)
        <aside class="flex min-w-0 flex-col gap-8 rounded-tarjeta bg-tarjeta p-4 sm:px-7 sm:py-7">{{ $aside }}</aside>
    @endisset
</div>
