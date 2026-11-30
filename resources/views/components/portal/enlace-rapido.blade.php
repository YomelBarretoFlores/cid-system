@props(['href', 'color' => 'celeste', 'nuevaPestana' => false])
<li class="flex items-center gap-2.5">
    <span aria-hidden="true" @class(['size-2 shrink-0 rounded-full', match ($color) {
        'marino' => 'bg-icono-marino',
        'lila' => 'bg-icono-lila',
        'rojo' => 'bg-icono-rojo',
        'ambar' => 'bg-icono-ambar',
        'verde' => 'bg-icono-verde',
        'rosa' => 'bg-icono-rosa',
        default => 'bg-icono-celeste',
    }])></span>
    <a href="{{ $href }}" @if ($nuevaPestana) target="_blank" rel="noopener" @else wire:navigate @endif class="text-secundario hover:text-enlace-hover hover:underline">{{ $slot }}</a>
</li>
