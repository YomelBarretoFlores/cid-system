@use('App\Modules\Docencia\Enums\EstadoDeSesion')
@props(['estado'])
@if ($estado === EstadoDeSesion::Pendiente)
    <span class="text-apagado">—</span>
@else
    <span @class([
        'inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1 text-[10.5px] leading-none font-bold',
        'bg-acento text-white' => $estado === EstadoDeSesion::Presente,
        'bg-peligro text-white' => $estado === EstadoDeSesion::Ausente,
        'bg-gris-fondo text-gris-texto' => $estado === EstadoDeSesion::NoDictada,
    ])>{{ $estado->sigla() }}</span>
@endif
