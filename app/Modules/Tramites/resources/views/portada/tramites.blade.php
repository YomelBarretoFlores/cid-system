@use('App\Shared\Ui\RecursoPublico')
@use('App\Modules\Tramites\Support\InformacionDelCentro')
<div class="grid grid-cols-[minmax(0,1fr)] gap-12 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:gap-14">
    <div class="preguntas-suaves flex min-w-0 flex-col gap-10">
        @foreach (InformacionDelCentro::TRAMITES as $grupo => $tramites)
            <section aria-label="{{ $grupo }}">
                <h3 class="border-b-2 border-marino-900 pb-3 font-display text-[20px] font-bold">{{ $grupo }}</h3>
                @foreach ($tramites as $tramite)
                    <details name="tramites" class="group border-b border-marino-900/15" @if ($loop->parent->first && $loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none items-start gap-4 py-4 transition-colors hover:text-real-600 [&::-webkit-details-marker]:hidden">
                            <span aria-hidden="true" class="w-4 shrink-0 text-[22px] leading-none text-real-600 transition-transform duration-300 group-open:rotate-45 motion-reduce:transition-none">+</span>
                            <span class="flex min-w-0 flex-1 flex-col justify-between gap-x-6 gap-y-1 sm:flex-row">
                                <span class="font-display text-[17px] font-semibold">{{ $tramite['nombre'] }}</span>
                                <span class="shrink-0 text-[15px] font-semibold text-marino-800 tabular-nums sm:text-right">
                                    @foreach (explode(' · ', $tramite['costo']) as $costo)
                                        <span class="block whitespace-nowrap">{{ $costo }}</span>
                                    @endforeach
                                </span>
                            </span>
                        </summary>
                        <div class="flex flex-col gap-3 pb-6 pl-8 text-[15.5px]">
                            <p class="text-pretty text-marino-800">{{ $tramite['para'] }}</p>
                            <p class="font-semibold">Requisitos</p>
                            <ol class="list-decimal space-y-1 pl-5 marker:font-semibold marker:text-real-600">
                                @foreach ($tramite['requisitos'] as $requisito)
                                    <li>{{ $requisito }}</li>
                                @endforeach
                            </ol>
                            @isset($tramite['aviso'])
                                <p class="border-l-4 border-dorado-500 bg-celeste-50 px-4 py-3 text-pretty">{{ $tramite['aviso'] }}</p>
                            @endisset
                        </div>
                    </details>
                @endforeach
            </section>
        @endforeach
    </div>
    <aside class="flex flex-col gap-8 self-start lg:sticky lg:top-36">
        <div class="flex flex-col items-start gap-4 border-t-4 border-dorado-500 bg-marino-900 p-6 text-white sm:p-7">
            <h3 class="font-display text-[20px] font-bold text-balance">Formato Único de Trámite (FUT)</h3>
            <p class="text-[15px] text-pretty text-white/85">Todos los trámites presenciales empiezan con esta solicitud. Imprímala y llénela con letra legible.</p>
            <x-publico.boton variante="dorado" :href="RecursoPublico::url(InformacionDelCentro::FUT)" download>Descargar FUT (PDF)</x-publico.boton>
        </div>
        <div>
            <h3 class="font-display text-[18px] font-bold">Cómo presentar su trámite</h3>
            <ol class="mt-3 list-decimal space-y-3 pl-5 text-[15px] text-marino-800 marker:font-bold marker:text-real-600">
                <li>{{ InformacionDelCentro::LUGAR_DE_PAGO }}</li>
                <li>Llene el FUT y reúna los requisitos.</li>
                <li>Presente todo en la secretaría del Centro de Idiomas.</li>
            </ol>
        </div>
    </aside>
</div>
