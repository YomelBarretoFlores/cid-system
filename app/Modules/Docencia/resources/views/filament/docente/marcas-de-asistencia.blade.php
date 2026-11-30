@if (! $cerrado)
    <p class="mb-2 text-xs text-terciario">P: presente · A: ausente. Toca la letra de un estudiante para cambiarla.</p>
@endif
<ul class="divide-y divide-borde-interno">
    @foreach ($estudiantes as $estudiante)
        @php($presente = ($estados[$estudiante->matriculaId] ?? '') === 'presente')
        <li class="flex items-center justify-between gap-3 py-2">
            <span class="text-sm text-tinta">{{ $estudiante->nombreCompleto }}</span>
            @if ($cerrado)
                <span class="text-sm text-secundario">{{ $presente ? 'Presente' : 'Ausente' }}</span>
            @else
                <button type="button" wire:click="alternar({{ $estudiante->matriculaId }})" data-marca="{{ $estudiante->matriculaId }}" aria-pressed="{{ $presente ? 'true' : 'false' }}" aria-label="{{ $estudiante->nombreCompleto }}: presente" title="{{ $presente ? 'Presente' : 'Ausente' }}"
                    @class(['flex size-10 shrink-0 items-center justify-center rounded-control text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-tinta', 'bg-positivo' => $presente, 'bg-peligro' => ! $presente])>
                    {{ $presente ? 'P' : 'A' }}
                </button>
            @endif
        </li>
    @endforeach
</ul>
