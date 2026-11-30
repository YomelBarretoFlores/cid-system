@props(['pasos', 'etiqueta', 'compacto' => false])
@if ($compacto)
    <ol {{ $attributes->class('flex flex-wrap items-center gap-x-2 gap-y-1 text-sm') }} aria-label="{{ $etiqueta }}">
        @foreach ($pasos as [$numero, $titulo, $estado, $tipo])
            <li @class(['flex items-baseline gap-1.5', 'font-semibold text-tinta' => $tipo === 'actual', 'text-secundario' => $tipo !== 'actual'])>
                @if ($tipo === 'hecho')
                    <x-heroicon-m-check aria-hidden="true" class="size-4 self-center text-positivo" /><span class="sr-only">{{ $numero }}, hecho</span>
                @else
                    <span aria-hidden="true">{{ $numero }}.</span>
                @endif
                <span>{{ $titulo }}</span>
                <span class="text-xs font-normal text-terciario">{{ $estado }}</span>
                @unless ($loop->last)<span aria-hidden="true" class="ml-1 text-terciario">›</span>@endunless
            </li>
        @endforeach
    </ol>
@else
<ol {{ $attributes->class('grid gap-2 sm:grid-flow-col sm:auto-cols-fr') }} aria-label="{{ $etiqueta }}">
    @foreach ($pasos as [$numero, $titulo, $estado, $tipo])
        <li @class(['flex items-center gap-3 rounded-interna px-3 py-2.5', 'bg-acento-claro' => $tipo === 'actual', 'bg-lienzo' => $tipo !== 'actual'])>
            <span @class(['flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-semibold',
                'bg-tinta text-white' => $tipo === 'actual', 'bg-positivo text-white' => $tipo === 'hecho', 'border-2 border-piedra-300 text-apagado' => $tipo === 'pendiente'])>
                @if ($tipo === 'hecho')
                    <x-heroicon-m-check aria-hidden="true" class="size-4" /><span class="sr-only">{{ $numero }}, hecho</span>
                @else
                    {{ $numero }}
                @endif
            </span>
            <span class="flex flex-col leading-tight">
                <span @class(['text-sm text-tinta', 'font-semibold' => $tipo === 'actual'])>{{ $titulo }}</span>
                <span class="text-xs text-terciario">{{ $estado }}</span>
            </span>
        </li>
    @endforeach
</ol>
@endif
