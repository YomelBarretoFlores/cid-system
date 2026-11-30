@props(['titulo', 'detalle', 'href' => null, 'color' => null, 'icono' => 'heroicon-o-document-text', 'pdf' => false, 'nuevaPestana' => false, 'motivo' => null])
@php($disponible = $href !== null && $motivo === null)
<li>
    @if ($disponible)
        <a href="{{ $href }}" @if ($pdf || $nuevaPestana) target="_blank" rel="noopener" @else wire:navigate @endif
            class="group -mx-2 flex items-center gap-3.5 rounded-control p-2 hover:bg-hover-suave focus-visible:shadow-foco focus-visible:outline-none">
    @else
        <span class="-mx-2 flex items-center gap-3.5 p-2 opacity-55" title="{{ $motivo }}">
    @endif
        <x-portal.icono-de-acceso :icono="$icono" :color="$color" @class(['grayscale' => ! $disponible]) />
        <span class="flex min-w-0 flex-col items-start gap-1">
            <span class="text-[14.5px] leading-snug font-medium group-hover:text-enlace-hover">{{ $titulo }}@if ($pdf && $disponible)<span class="sr-only"> (PDF, se abre en otra pestaña)</span>@endif</span>
            <span class="rounded-[4px] bg-gris-fondo px-1.5 py-px text-[11.5px] leading-[1.5] font-semibold text-gris-texto">{{ $motivo ?? $detalle }}</span>
        </span>
    @if ($disponible)
        </a>
    @else
        </span>
    @endif
</li>
