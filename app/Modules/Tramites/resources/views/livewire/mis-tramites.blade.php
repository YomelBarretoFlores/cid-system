@use('App\Modules\Tramites\Enums\AccionFinal')
@use('App\Modules\Tramites\Enums\CampoFut')
@use('App\Modules\Tramites\Enums\EstadoTramite')
@use('App\Modules\Tramites\Support\PresentacionDelExamen')
@use('App\Modules\Tramites\Support\PresentacionDelResultado')
<div class="flex flex-col gap-2 sm:gap-3.5">
    <x-portal.encabezado titulo="Trámites">
        Inicia tu trámite en línea con el FUT digital y sigue su avance etapa por etapa. Recibirás un correo en cada cambio de estado.
        @if (! $tipo && $tipos->isNotEmpty())
            <x-slot:acciones>
                <x-portal.boton href="#nuevo-tramite" tamano="compacto"><x-heroicon-o-plus aria-hidden="true" class="size-4" />Nuevo trámite</x-portal.boton>
            </x-slot:acciones>
        @endif
    </x-portal.encabezado>

    @if ($registrado = session('tramiteRegistrado'))
        <section role="status" class="flex flex-col items-center gap-2 rounded-tarjeta bg-verde-fondo px-6 py-7 text-center text-verde-texto">
            <x-heroicon-o-check-circle aria-hidden="true" class="size-11" />
            <h2 class="text-[21px] font-semibold">Trámite registrado</h2>
            <p class="text-[14px]">Tu número de trámite</p>
            <p class="text-[26px] font-bold tracking-[0.04em] tabular-nums">{{ $registrado }}</p>
            <p class="max-w-[620px] text-[14px]">{{ session('estado') }}</p>
            <a href="{{ route('estudiante.tramites.cargo', $registrado) }}" target="_blank" rel="noopener" class="mt-1 text-[14px] font-semibold underline underline-offset-2">Imprimir cargo</a>
        </section>
    @endif

    <div class="grid items-start gap-2 sm:gap-3.5 xl:grid-cols-[minmax(0,1fr)_300px]">
        <div class="flex min-w-0 flex-col gap-2 sm:gap-3.5">
            <x-portal.tarjeta titulo="Mis trámites">
                @if ($tramites->isEmpty())
                    <x-portal.vacio titulo="Aún no tienes trámites." icono="heroicon-o-document-text">Elige uno en «Nuevo trámite» para iniciarlo.</x-portal.vacio>
                @else
                    <ul role="list" class="flex flex-col gap-3">
                        @foreach ($tramites as $tramite)
                            @php([$icono, $color] = $tramite->accion_final->icono())
                            <li wire:key="tramite-{{ $tramite->id }}" class="flex flex-col gap-4 rounded-interna border border-borde-interno p-4 sm:p-5">
                                <div class="flex flex-wrap items-start gap-3.5">
                                    <x-portal.icono-de-acceso :icono="$icono" :color="$color" />
                                    <div class="flex min-w-0 flex-1 flex-col">
                                        <span class="text-[12.5px] font-semibold tracking-[0.06em] text-apagado uppercase tabular-nums">N.º {{ $tramite->codigo }}</span>
                                        <h3 class="text-[16px] font-semibold">{{ $tramite->tipo_nombre }}</h3>
                                        <span class="text-[13px] text-secundario">
                                            @if ($tramite->datos['matricula'] ?? $tramite->datos['idioma'] ?? null){{ $tramite->datos['matricula'] ?? $tramite->datos['idioma'] }} · @endif
                                            Iniciado el <time datetime="{{ $tramite->created_at->toIso8601String() }}">{{ $tramite->created_at->timezone('America/Lima')->format('d/m/Y') }}</time>
                                        </span>
                                    </div>
                                    <x-portal.insignia :color="$tramite->estado->color()">{{ $tramite->estado->etiqueta() }}</x-portal.insignia>
                                </div>

                                <x-portal.etapas :etapas="$tramite->etapas" :actual="$tramite->etapa_actual" :observado="$tramite->estado === EstadoTramite::Observado" :finalizado="$tramite->estado === EstadoTramite::Finalizado" />

                                @if ($tramite->estado === EstadoTramite::EnProceso && ($examen = PresentacionDelExamen::texto($tramite)))
                                    <p class="rounded-interna bg-azul-fondo px-3.5 py-2.5 text-[13.5px] text-azul-texto"><strong>Tu examen:</strong> {{ $examen }}</p>
                                @endif
                                @if ($resultado = PresentacionDelResultado::texto($tramite))
                                    <p class="rounded-interna bg-verde-fondo px-3.5 py-2.5 text-[13.5px] font-medium text-verde-texto">{{ $resultado }}</p>
                                @endif
                                @if ($tramite->estado === EstadoTramite::Observado)
                                    <p class="rounded-interna bg-ambar-fondo px-3.5 py-2.5 text-[13.5px] text-ambar-texto"><strong>Observación:</strong> {{ $tramite->observacion }}</p>
                                @elseif ($tramite->estado === EstadoTramite::Cerrado)
                                    <p class="rounded-interna bg-rojo-fondo px-3.5 py-2.5 text-[13.5px] text-rojo-texto">El CILN cerró este trámite sin atenderlo: {{ $tramite->motivo_cierre }}</p>
                                @elseif ($tramite->estado === EstadoTramite::PendientePago)
                                    <p class="rounded-interna bg-azul-fondo px-3.5 py-2.5 text-[13.5px] text-azul-texto">
                                        Falta validar el pago de la tasa ({{ $tramite->tipo_concepto?->etiqueta() }}).
                                        <a href="{{ route('estudiante.pagos') }}" class="font-semibold underline underline-offset-2">Registra tu recibo en Registro de pagos</a>; el trámite continúa cuando el CILN lo valide.
                                    </p>
                                @endif

                                <div class="flex flex-wrap items-center gap-2 border-t border-separador pt-3.5">
                                    @if ($tramite->documento_id !== null)
                                        <x-portal.boton :href="route('estudiante.documentos.pdf', $tramite->documento_id)" tamano="compacto"><x-heroicon-o-arrow-down-tray aria-hidden="true" class="size-4" />Descargar documento</x-portal.boton>
                                    @endif
                                    <x-portal.boton :href="route('estudiante.tramites.cargo', $tramite->codigo)" variante="secundario" tamano="compacto" target="_blank" rel="noopener"><x-heroicon-o-printer aria-hidden="true" class="size-4" />Imprimir cargo</x-portal.boton>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-portal.tarjeta>

            <x-portal.tarjeta id="nuevo-tramite" titulo="Nuevo trámite" :descripcion="$tipo ? null : 'Elige el trámite que necesitas. Verás sus requisitos antes de iniciarlo.'" class="scroll-mt-4">
                @if (! $tipo)
                    @if ($tipos->isEmpty())
                        <x-portal.alerta>Por ahora no hay trámites disponibles.</x-portal.alerta>
                    @else
                        <ul role="list" class="grid gap-3 sm:grid-cols-2 2xl:grid-cols-3">
                            @foreach ($tipos as $disponible)
                                @php([$icono, $color] = $disponible->accion_final->icono())
                                <li wire:key="tipo-{{ $disponible->id }}">
                                    <button type="button" wire:click="elegir({{ $disponible->id }})" aria-label="Elegir {{ $disponible->nombre }}"
                                        class="group flex h-full w-full flex-col gap-3 rounded-interna border border-borde-interno p-4 text-left transition-colors hover:border-acento hover:bg-hover-suave focus-visible:shadow-foco focus-visible:outline-none">
                                        <span class="flex items-start gap-3">
                                            <x-portal.icono-de-acceso :icono="$icono" :color="$color" />
                                            <span class="flex min-w-0 flex-col items-start gap-1">
                                                <span class="font-semibold leading-snug">{{ $disponible->nombre }}</span>
                                                <span class="rounded-[4px] bg-gris-fondo px-1.5 py-px text-[11.5px] font-semibold text-gris-texto">{{ $disponible->cobraTasa() ? 'Tasa: '.$disponible->tipo_concepto?->etiqueta() : 'Sin tasa' }}</span>
                                            </span>
                                        </span>
                                        @if ($disponible->requisitos)
                                            <span class="line-clamp-2 text-[13px] text-secundario">{{ $disponible->requisitos }}</span>
                                        @endif
                                        <span class="mt-auto inline-flex items-center gap-1 text-[13.5px] font-semibold text-enlace group-hover:text-enlace-hover">Elegir<x-heroicon-o-arrow-right aria-hidden="true" class="size-3.5" /></span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    @php([$icono, $color] = $tipo->accion_final->icono())
                    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_260px]">
                        <div class="flex min-w-0 flex-col gap-3.5">
                            <div class="flex items-center gap-3">
                                <x-portal.icono-de-acceso :icono="$icono" :color="$color" />
                                <div class="flex flex-col">
                                    <span class="text-[12.5px] text-apagado">Formulario Único de Trámite</span>
                                    <h3 class="text-[17px] font-semibold">{{ $tipo->nombre }}</h3>
                                </div>
                            </div>
                @error('solicitud')
                                <x-portal.alerta tipo="error">{{ $message }}</x-portal.alerta>
                            @enderror

                            @if ($tipo->cobraTasa())
                                <x-portal.alerta>Este trámite tiene una tasa ({{ $tipo->tipo_concepto?->etiqueta() }}). Si ya tienes un pago validado sin usar, se aplica solo; si no, regístralo en <a href="{{ route('estudiante.pagos') }}" class="font-semibold underline underline-offset-2">Registro de pagos</a>.</x-portal.alerta>
                            @endif

                            <form wire:submit="solicitar" class="flex flex-col gap-3.5" novalidate>
                                @foreach ($campos as ['campo' => $campo, 'obligatorio' => $obligatorio, 'opciones' => $opciones])
                                    @php($etiqueta = $campo->etiqueta().($obligatorio ? '' : ' (opcional)'))
                                    @switch($campo)
                                        @case(CampoFut::Matricula)
                                            @if ($opciones === [])
                                                <x-portal.alerta tipo="aviso">No tienes matrículas activas para este trámite.</x-portal.alerta>
                                            @else
                                                <x-portal.seleccion nombre="matricula" :etiqueta="$etiqueta" :opciones="$opciones" vacio="Elige tu matrícula" />
                                            @endif
                                            @break
                                        @case(CampoFut::Idioma)
                                            @if (! $tipo->accion_final->validaIdiomaYNivel())
                                                <x-portal.seleccion nombre="idioma" :etiqueta="$etiqueta" :opciones="$opciones" vacio="Elige el idioma" />
                                            @elseif ($opciones === [])
                                                <x-portal.alerta tipo="aviso">{{ $tipo->accion_final->pideNivelesConNotas() ? 'Aún no apruebas ningún ciclo con acta final cerrada.' : 'Aún no completas un nivel por certificar, o ya tienes sus certificados.' }}</x-portal.alerta>
                                            @else
                                                <x-portal.seleccion nombre="nivel" etiqueta="Idioma y nivel" :opciones="$opciones" vacio="Elige el nivel" />
                                            @endif
                                            @break
                                        @case(CampoFut::Nivel)
                                            <x-portal.seleccion nombre="nivel" :etiqueta="$etiqueta" :opciones="$opciones" vacio="Elige el nivel" />
                                            @break
                                        @case(CampoFut::Programa)
                                            <x-portal.seleccion nombre="programa" :etiqueta="$etiqueta" :opciones="$opciones" vacio="Elige tu programa" />
                                            @break
                                        @case(CampoFut::Mencion)
                                            <x-portal.seleccion nombre="mencionGrado" :etiqueta="$etiqueta" :opciones="$grados" vacio="Elija el grado" />
                                            <x-portal.campo nombre="mencionTexto" etiqueta="Mención en" ayuda="Por ejemplo: Educación Superior." maxlength="150" />
                                            @break
                                        @case(CampoFut::Modalidad)
                                            <x-portal.campo nombre="modalidad" :etiqueta="$etiqueta" ayuda="Por ejemplo: Ciclo regular, Jóvenes y Adultos." maxlength="100" />
                                            @break
                                        @case(CampoFut::Exposicion)
                                            <x-portal.texto-largo nombre="exposicion" :etiqueta="$etiqueta" />
                                            @break
                                        @case(CampoFut::Celular)
                                            <x-portal.campo nombre="celular" :etiqueta="$etiqueta" tipo="tel" inputmode="numeric" maxlength="11" />
                                            @break
                                        @case(CampoFut::Motivo)
                                            <x-portal.texto-largo nombre="motivo" :etiqueta="$etiqueta" />
                                            @break
                                    @endswitch
                                @endforeach
                                @foreach ($tipo->adjuntos as $indice => $pedido)
                                    <x-portal.archivo nombre="adjuntos.{{ $indice }}" :etiqueta="$pedido['nombre'].($pedido['obligatorio'] ? '' : ' (opcional)')"
                                        acepta="image/jpeg,image/png,application/pdf" :formatos="'PDF, JPG o PNG, hasta '.app(\App\Shared\Parametros\Contracts\ParametrosDelSistema::class)()->adjuntoMaximoMb.' MB'" />
                                @endforeach
                                <x-portal.texto-largo nombre="comentario" etiqueta="Comentario (opcional)" filas="2" />

                                <div class="flex flex-wrap gap-2">
                                    <x-portal.boton accion="solicitar">Iniciar trámite</x-portal.boton>
                                    <x-portal.boton type="button" variante="secundario" wire:click="cancelar">Cancelar</x-portal.boton>
                                </div>
                            </form>
                        </div>
                        <aside class="flex flex-col gap-4 rounded-interna bg-lienzo p-4 text-[13.5px]">
                            @if ($tipo->requisitos)
                                <div class="flex flex-col gap-1">
                                    <h4 class="font-semibold">Requisitos</h4>
                                    <p class="text-secundario">Requisitos: {{ $tipo->requisitos }}</p>
                                </div>
                            @endif
                            <div class="flex flex-col gap-1">
                                <h4 class="font-semibold">Tasa</h4>
                                <p class="text-secundario">{{ $tipo->cobraTasa() ? $tipo->tipo_concepto?->etiqueta().': se paga en Registro de pagos.' : 'Este trámite no tiene tasa.' }}</p>
                            </div>
                            @if ($tipo->etapas->isNotEmpty())
                                <div class="flex flex-col gap-2">
                                    <h4 class="font-semibold">Así avanza tu trámite</h4>
                                    <ol class="flex flex-col gap-2">
                                        @foreach ($tipo->etapas as $etapa)
                                            <li class="flex items-center gap-2.5 text-secundario"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-tarjeta text-[12px] font-semibold text-tinta ring-1 ring-borde">{{ $loop->iteration }}</span>{{ $etapa->nombre }}</li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endif
                        </aside>
                    </div>
                @endif
            </x-portal.tarjeta>
        </div>

        <aside class="flex flex-col gap-4 rounded-tarjeta bg-tarjeta p-5 sm:px-6 xl:sticky xl:top-4">
            <h2 class="text-[15.5px] font-semibold">¿Cómo funciona?</h2>
            <ol class="flex flex-col gap-4 text-[13.5px]">
                @foreach ([['Elige el trámite', 'Revisa sus requisitos y su tasa.', 'heroicon-o-squares-2x2', 'marino'], ['Completa el FUT digital', 'Con tus datos y los adjuntos que pida.', 'heroicon-o-pencil-square', 'lila'], ['Paga la tasa', 'Registra tu recibo en Registro de pagos si el trámite la cobra.', 'heroicon-o-banknotes', 'ambar'], ['Sigue el avance', 'Te avisamos por correo en cada etapa y descargas tu documento aquí.', 'heroicon-o-check-badge', 'verde']] as [$paso, $detalle, $iconoPaso, $colorPaso])
                    <li class="flex items-start gap-3">
                        <x-portal.icono-de-acceso :icono="$iconoPaso" :color="$colorPaso" class="size-9! [&>svg]:size-[18px]!" />
                        <span class="flex flex-col"><span class="font-semibold">{{ $loop->iteration }}. {{ $paso }}</span><span class="text-secundario">{{ $detalle }}</span></span>
                    </li>
                @endforeach
            </ol>
        </aside>
    </div>
</div>
