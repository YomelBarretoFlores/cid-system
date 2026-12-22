@props(['resaltado' => '', 'despues' => '', 'etiqueta' => null, 'nivel' => 'h2', 'centrado' => false, 'claro' => false, 'editar' => null])
<div {{ $attributes->class(['flex flex-col gap-4', 'items-center text-center' => $centrado]) }}>
    @if ($etiqueta)
        <span @class(['flex items-center gap-2 text-[13.5px] font-medium', 'text-white/90' => $claro, 'text-marino-800/80' => ! $claro])>
            <span aria-hidden="true" class="size-1.5 bg-dorado-500"></span>
            {{ $etiqueta }}
        </span>
    @endif
    <{{ $nivel }} @class(['font-display text-[clamp(27px,3vw,38px)] leading-[1.14] font-bold tracking-[-0.015em] text-balance', 'text-white' => $claro, 'text-marino-900' => ! $claro])>{{ $slot }} {{ $resaltado }}{{ $despues }}</{{ $nivel }}>
    <x-publico.editar :atajo="$editar" :claro="$claro" />
</div>
