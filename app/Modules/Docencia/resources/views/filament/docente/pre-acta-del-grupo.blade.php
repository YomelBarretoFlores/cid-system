@use('App\Modules\Docencia\Filament\Docente\Pages\PreActaDelGrupo')
<x-filament-panels::page>
    @if ($esquema === null)
        <x-filament::empty-state heading="El grupo no tiene un sistema de evaluación vigente; pide a coordinación que lo registre." icon="heroicon-o-clipboard-document-list" />
    @elseif ($estudiantes === [])
        <x-filament::empty-state heading="El grupo no tiene estudiantes matriculados." icon="heroicon-o-user-group" />
    @else
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <x-ciln.pasos :pasos="$etapas" etiqueta="Etapas del acta final" compacto />
            @if ($etapas[1][3] === 'actual')
                <a href="{{ route('filament.docente.pages.grupos.acta', $this->grupoId) }}" class="text-sm font-medium text-tinta underline underline-offset-2 focus-visible:shadow-foco focus-visible:outline-none">Revisar el acta final</a>
            @endif
        </div>

        @if ($cerradas)
            <x-filament::callout color="warning" icon="heroicon-o-lock-closed" :heading="$cerradas" />
        @endif

        @php($columnas = $esquema->ingresadas())
        <x-ciln.cambios-sin-guardar actual="notas" base="notasGuardadas" :numerico="true" class="min-w-0">
        <form wire:submit="guardar" novalidate class="flex min-w-0 flex-col gap-3">
            <p class="text-sm text-secundario">{{ $esquema->nombre }} · notas de 0 a {{ PreActaDelGrupo::numero($esquema->notaMaxima) }}, con hasta dos decimales. Deja en blanco lo que aún no evalúas; al cerrar, una nota en blanco cuenta como cero.</p>

            <div class="overflow-x-auto">
                <table class="tabla-formal compacta min-w-[420px]">
                    <thead>
                        <tr>
                            <th scope="col" class="w-12 centro">N.º</th>
                            <th scope="col">Apellidos y nombres</th>
                            @foreach ($columnas as $componente)
                                <th scope="col" class="w-28 centro">
                                    {{ $componente->nombre }}
                                    <span class="block text-[11px] font-normal normal-case text-terciario">{{ $registradas[$componente->id] ?? 0 }} de {{ count($estudiantes) }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($estudiantes as $estudiante)
                            <tr wire:key="estudiante-{{ $estudiante->matriculaId }}">
                                <td class="centro">{{ $loop->iteration }}</td>
                                <td>{{ $estudiante->nombreCompleto }}</td>
                                @foreach ($columnas as $componente)
                                    <td class="centro tabular-nums">
                                        @if ($cerradas)
                                            {{ ($notas[$estudiante->matriculaId][$componente->id] ?? '') ?: '—' }}
                                        @else
                                            <x-filament::input.wrapper class="mx-auto w-[4.5rem]" x-bind:class="cambiada('{{ $estudiante->matriculaId }}', '{{ $componente->id }}') && 'ring-2! ring-acento!'">
                                                <x-filament::input type="text" inputmode="decimal" placeholder="—" class="px-1.5! py-1! text-center text-sm!" wire:model="notas.{{ $estudiante->matriculaId }}.{{ $componente->id }}" aria-label="{{ $componente->nombre }} de {{ $estudiante->nombreCompleto }}" />
                                            </x-filament::input.wrapper>
                                            <span class="sr-only" x-show="cambiada('{{ $estudiante->matriculaId }}', '{{ $componente->id }}')" x-cloak>sin guardar</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @unless ($cerradas)
                <div class="sticky bottom-0 z-10 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-borde bg-tarjeta py-3">
                    <x-filament::button type="submit">Guardar notas</x-filament::button>
                    <x-ciln.contador-de-cambios />
                </div>
            @endunless
        </form>
    </x-ciln.cambios-sin-guardar>
    @endif
</x-filament-panels::page>
