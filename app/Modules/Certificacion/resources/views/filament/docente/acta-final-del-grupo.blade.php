@use('App\Modules\Certificacion\Filament\Docente\Pages\ActaFinalDelGrupo')
@use('App\Shared\Ui\Formato')
@use('Illuminate\Support\Str')
<x-filament-panels::page>
    @if ($aviso)
        <x-filament::callout color="success" icon="heroicon-o-check-circle" :heading="$aviso" />
    @endif
    @error('acta')
        <x-filament::callout color="danger" icon="heroicon-o-exclamation-triangle" :heading="$message" />
    @enderror

    @if ($problema)
        <x-filament::empty-state :heading="$problema" icon="heroicon-o-clipboard-document-list" />
    @else
        <div class="flex flex-col gap-1 text-sm">
            @if ($acta->estaCerrada())
                <p class="flex flex-wrap items-center gap-2">
                    <x-filament::badge color="success">Cerrada</x-filament::badge>
                    <span class="text-secundario">Cerrada el {{ Formato::fechaCorta($acta->validadaEn) }}. Para corregirla, el administrador debe autorizar una rectificación.</span>
                </p>
            @elseif ($editable)
                <p class="flex flex-wrap items-center gap-2">
                    <x-filament::badge color="warning">En rectificación</x-filament::badge>
                    <span class="text-secundario">Corrige las notas, guárdalas y vuelve a validar el acta para cerrarla.</span>
                </p>
                @if ($motivo)
                    <p class="text-terciario">Motivo autorizado: {{ $motivo }}</p>
                @endif
            @else
                <p class="flex flex-wrap items-center gap-2">
                    <x-filament::badge color="info">Vista previa</x-filament::badge>
                    <span class="text-secundario">
                        @if ($curso->actasInicio && $curso->actasFin)
                            Se valida del {{ Formato::fechaCorta($curso->actasInicio) }} al {{ Formato::fechaCorta($curso->actasFin) }}.
                        @else
                            El periodo aún no tiene fechas para actas finales.
                        @endif
                    </span>
                </p>
                <p class="text-xs text-terciario">Se calcula con las notas de la pre-acta. Al validarla, el acta se cierra y solo cambia con autorización del administrador.</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="tabla-formal compacta min-w-[560px]">
                <tbody>
                    <tr>
                        <th scope="row" class="w-36">Idioma</th>
                        <td>{{ $acta->idioma }}</td>
                        <th scope="row" class="w-36">Nivel y ciclo</th>
                        <td>{{ $acta->nivel->etiqueta() }} · {{ $acta->ciclos() }}</td>
                    </tr>
                    <tr>
                        <th scope="row">Periodo académico</th>
                        <td>{{ $acta->periodo }}</td>
                        <th scope="row">Docente</th>
                        <td>{{ $acta->docente }} ({{ $acta->docenteCodigo() }})</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <form wire:submit="guardar" novalidate class="flex min-w-0 flex-col gap-3">
            <div class="flex flex-col gap-0.5">
                <p class="text-sm text-tinta">{{ ActaFinalDelGrupo::lineaDeResumen($acta) }}</p>
                <p class="text-xs text-terciario">NSP: sin ninguna nota registrada. {{ $acta->esquema }} · notas de 0 a {{ Formato::nota($acta->notaMaxima) }}; las columnas calculadas y el promedio siguen este sistema de evaluación.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="tabla-formal compacta min-w-[640px]">
                    <thead>
                        <tr>
                            <th scope="col" class="w-12 centro">N.º</th>
                            <th scope="col">Apellidos y nombres</th>
                            <th scope="col" class="centro">DNI</th>
                            @foreach ($acta->columnas() as $componente)
                                <th scope="col" class="centro">{{ $componente->nombre }}</th>
                            @endforeach
                            @if ($acta->esAcelerada())
                                <th scope="col" class="centro">Promedio ciclo {{ Formato::romano($acta->cicloNumero) }}</th>
                                <th scope="col" class="centro">Estado ciclo {{ Formato::romano($acta->cicloNumero) }}</th>
                                <th scope="col" class="centro">Promedio ciclo {{ Formato::romano((int) $acta->cicloNumeroHasta) }}</th>
                                <th scope="col" class="centro">Estado ciclo {{ Formato::romano((int) $acta->cicloNumeroHasta) }}</th>
                            @else
                                <th scope="col" class="centro">Promedio</th>
                                <th scope="col" class="centro">Estado final</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($acta->filas as $fila)
                            <tr wire:key="fila-{{ $fila->matriculaId }}">
                                <td class="centro">{{ $loop->iteration }}</td>
                                <td>{{ $fila->estudiante }}</td>
                                <td class="centro tabular-nums">{{ Str::chopStart($fila->documento, 'DNI ') }}</td>
                                @foreach ($acta->columnas() as $componente)
                                    <td class="centro tabular-nums">
                                        @if ($editable && $componente->esIngresada())
                                            <x-filament::input.wrapper class="mx-auto w-[4.5rem]">
                                                <x-filament::input type="text" inputmode="decimal" placeholder="—" class="px-1.5! py-1! text-center text-sm!" wire:model="notas.{{ $fila->matriculaId }}.{{ $componente->id }}" aria-label="{{ $componente->nombre }} de {{ $fila->estudiante }}" />
                                            </x-filament::input.wrapper>
                                        @else
                                            {{ $fila->celda($componente) }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="centro font-semibold tabular-nums">{{ $fila->promedio ?? '—' }}</td>
                                <td class="centro whitespace-nowrap">{{ $fila->estadoFinal->etiqueta() }}</td>
                                @if ($acta->esAcelerada())
                                    <td class="centro font-semibold tabular-nums">{{ $fila->promedioHasta ?? '—' }}</td>
                                    <td class="centro whitespace-nowrap">{{ $fila->estadoFinalHasta?->etiqueta() }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($editable)
                <div class="sticky bottom-0 z-10 border-t border-borde bg-tarjeta py-3">
                    <x-filament::button type="submit" color="gray">Guardar notas</x-filament::button>
                </div>
            @endif
        </form>
    @endif
</x-filament-panels::page>
