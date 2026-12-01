@props(['titulo', 'descripcion' => null])
<div class="flex flex-col gap-6">
    <header class="flex flex-col gap-1.5 text-center">
        <h1 class="text-[24px] leading-[1.2] font-semibold tracking-[-0.02em]">{{ $titulo }}</h1>
        <p class="text-pretty text-[14.5px] text-secundario">{{ $descripcion ?? 'Sistema de Gestión Académica del Centro de Idiomas y Lenguas Nativas · UNASAM' }}</p>
    </header>

    {{ $slot }}

    @isset($pie)
        <p class="flex flex-wrap justify-center gap-1.5 text-center text-[14.5px] text-secundario">{{ $pie }}</p>
    @endisset
</div>
