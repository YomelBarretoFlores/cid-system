@props(['id', 'etiqueta', 'nombre', 'ayuda' => null])
<div {{ $attributes->class('flex flex-col gap-1.5') }}>
    @isset($junto)
        <div class="flex items-baseline justify-between gap-3">
            <label for="{{ $id }}" class="text-[14.5px] font-medium">{{ $etiqueta }}</label>
            <span class="text-[13.5px]">{{ $junto }}</span>
        </div>
    @else
        <label for="{{ $id }}" class="text-[14.5px] font-medium">{{ $etiqueta }}</label>
    @endisset
    {{ $slot }}
    @if ($ayuda)
        <p id="{{ $id }}-ayuda" class="text-[13px] text-terciario">{{ $ayuda }}</p>
    @endif
    @error($nombre)
        <p id="{{ $id }}-error" class="text-[13px] font-medium text-peligro">{{ $message }}</p>
    @enderror
</div>
