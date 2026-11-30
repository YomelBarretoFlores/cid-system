<x-filament-panels::page>
    <p class="text-sm text-secundario">
        @if ($delegado)
            Delegado: <span class="font-medium text-tinta">{{ $delegado }}</span> · @if ($alterno)Alterno: <span class="font-medium text-tinta">{{ $alterno }}</span>@else Sin alterno @endif
        @else
            Este grupo todavía no tiene delegado.
        @endif
    </p>

    @if (! $hayClases)
        <x-filament::empty-state heading="Este grupo todavía no tiene clases para registrar." description="Solo se registran clases del horario cuyo llamado de inicio ya abrió." icon="heroicon-o-calendar-days" />
    @else
        <x-ciln.cambios-sin-guardar actual="estados" base="estadosBase" sin-guardar="sinGuardar" aviso="Asistencia aún no guardada" class="grid gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
            <nav aria-label="Clases del grupo">
                <ul x-on:click.capture="const boton = $event.target.closest('[data-clase]'); if (boton && pendientes > 0) { $event.stopPropagation(); pedir(() => $wire.seleccionar(boton.dataset.clase)); }" class="flex gap-2 overflow-x-auto pb-1 lg:max-h-[70vh] lg:flex-col lg:overflow-y-auto lg:overflow-x-visible"
                    x-data x-init="$nextTick(() => $el.querySelector('[aria-current=true]')?.scrollIntoView({ block: 'nearest', inline: 'nearest' }))">
                    @foreach ($clases as $clase)
                        <li class="shrink-0 lg:shrink">
                            <button type="button" @disabled($clase['futura']) wire:click="seleccionar(@js($clase['clave']))" data-clase="{{ $clase['clave'] }}" aria-current="{{ $clase['clave'] === $this->clase ? 'true' : 'false' }}"
                                @class(['flex w-full min-w-40 flex-col rounded-interna border px-3 py-2 text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-tinta lg:min-w-0', 'border-tinta bg-acento-claro' => $clase['clave'] === $this->clase, 'border-borde bg-tarjeta hover:bg-hover-suave' => $clase['clave'] !== $this->clase && ! $clase['futura'], 'cursor-not-allowed border-borde bg-tarjeta opacity-60' => $clase['futura']])>
                                <span class="text-sm font-semibold text-tinta">{{ $clase['fecha'] }}</span>
                                <span class="text-xs text-secundario">{{ $clase['horas'] }}</span>
                                @if ($clase['estado'] !== '')
                                    <span class="text-xs text-terciario">{{ $clase['estado'] }}</span>
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <form wire:submit="guardar" class="flex min-w-0 flex-col gap-6" novalidate>
                {{ $this->form }}

                @if (! $hayEstudiantes)
                    <x-filament::empty-state heading="El grupo no tiene estudiantes matriculados." icon="heroicon-o-user-group" />
                @elseif ($boton)
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <x-filament::button type="submit">{{ $boton }}</x-filament::button>
                        <x-ciln.contador-de-cambios />
                    </div>
                @endif
            </form>
        </x-ciln.cambios-sin-guardar>
    @endif
</x-filament-panels::page>
