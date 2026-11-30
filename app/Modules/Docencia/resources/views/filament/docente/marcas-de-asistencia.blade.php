@php($editable = $columna !== null)
@if ($editable)
    <p class="px-3 py-2 text-xs text-terciario">P: presente · A: ausente. Toca la letra para cambiarla; lo que cambies queda marcado hasta guardar.</p>
@endif
<div class="overflow-x-auto">
    <table class="tabla-formal compacta min-w-[420px]">
        <thead>
            <tr>
                <th scope="col" class="w-12 centro">N.º</th>
                <th scope="col">Apellidos y nombres</th>
                @foreach ($columnas as $titulo)
                    <th scope="col" class="w-32 centro">{{ $titulo }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($estudiantes as $estudiante)
                @php($presente = ($estados[$estudiante->matriculaId] ?? '') === 'presente')
                <tr>
                    <td class="centro">{{ $loop->iteration }}</td>
                    <td>{{ $estudiante->nombreCompleto }}</td>
                    @foreach (array_keys($columnas) as $llamado)
                        <td class="centro">
                            @if ($columna === $llamado)
                                <button type="button" wire:click="alternar({{ $estudiante->matriculaId }})" data-marca="{{ $estudiante->matriculaId }}" aria-pressed="{{ $presente ? 'true' : 'false' }}" aria-label="{{ $estudiante->nombreCompleto }}: presente" title="{{ $presente ? 'Presente' : 'Ausente' }}"
                                    @class(['relative inline-flex size-7 items-center justify-center rounded-control text-sm font-semibold leading-none text-white before:absolute before:-inset-1.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-tinta', 'bg-positivo' => $presente, 'bg-peligro' => ! $presente]) x-bind:class="cambiada({{ $estudiante->matriculaId }}) && 'ring-2 ring-offset-2 ring-acento'" x-bind:data-sin-guardar="cambiada({{ $estudiante->matriculaId }})">
                                    {{ $presente ? 'P' : 'A' }}<span class="sr-only" x-show="cambiada({{ $estudiante->matriculaId }})" x-cloak>, sin guardar</span>
                                </button>
                            @else
                                @php($guardada = $guardadas[$estudiante->matriculaId][$llamado] ?? null)
                                @if ($guardada === null)
                                    <span class="text-terciario" aria-label="Sin llamado">—</span>
                                @else
                                    <span class="font-semibold text-tinta" aria-hidden="true">{{ $guardada === 'presente' ? 'P' : 'A' }}</span>
                                    <span class="sr-only">{{ $guardada === 'presente' ? 'Presente' : 'Ausente' }}</span>
                                @endif
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
