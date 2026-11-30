@props(['icono', 'color' => 'celeste'])
<span aria-hidden="true" {{ $attributes->class([
    'flex size-11 shrink-0 items-center justify-center rounded-full text-white',
    match ($color) {
        'marino' => 'bg-icono-marino',
        'lila' => 'bg-icono-lila',
        'rojo' => 'bg-icono-rojo',
        'ambar' => 'bg-icono-ambar',
        'verde' => 'bg-icono-verde',
        'rosa' => 'bg-icono-rosa',
        default => 'bg-icono-celeste',
    },
]) }}>
    <x-dynamic-component :component="$icono" class="size-[22px]" />
</span>
