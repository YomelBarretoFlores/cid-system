@use('App\Modules\Pagos\Enums\EstadoPago')
<div class="flex flex-col gap-2 sm:gap-3.5">
    <x-portal.encabezado titulo="Registro de pagos">
        Ve todos los pagos que has registrado y registra tus recibos.
        <x-slot:acciones>
            <x-portal.boton type="button" tamano="compacto" wire:click="$toggle('registrando')"
                aria-controls="registro-de-recibo" aria-expanded="{{ $registrando ? 'true' : 'false' }}">
                <x-heroicon-o-plus aria-hidden="true" class="size-4" />Registrar recibo
            </x-portal.boton>
        </x-slot:acciones>
    </x-portal.encabezado>

    <dl class="grid grid-cols-2 gap-2 sm:gap-3.5 xl:grid-cols-4">
        @foreach ([['Total registrado', 'S/ '.$resumen['total'], 'heroicon-o-banknotes', 'marino'], ['Validado', 'S/ '.$resumen['validados'], 'heroicon-o-check-circle', 'verde'], ['Por validar', 'S/ '.$resumen['porValidar'], 'heroicon-o-clock', 'ambar'], ['Recibos rechazados', $resumen['rechazados'], 'heroicon-o-x-circle', 'rojo']] as [$etiqueta, $valor, $icono, $color])
            <div class="flex items-center gap-2.5 rounded-tarjeta bg-tarjeta p-3 sm:gap-3.5 sm:px-5 sm:py-4">
                <x-portal.icono-de-acceso :icono="$icono" :color="$color" class="max-sm:size-8 max-sm:[&>svg]:size-4" />
                <div class="flex min-w-0 flex-col">
                    <dt class="text-[12px] leading-tight text-apagado sm:text-[13px]">{{ $etiqueta }}</dt>
                    <dd class="text-[16px] leading-tight font-semibold tabular-nums sm:text-[21px]">{{ $valor }}</dd>
                </div>
            </div>
        @endforeach
    </dl>

    @if ($registrando)
        <x-portal.tarjeta id="registro-de-recibo" titulo="Registrar un recibo" descripcion="Completa los tres pasos con los datos de tu boleta o voucher.">
            <form wire:submit="registrar" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_280px]" novalidate>
                <div class="flex min-w-0 flex-col gap-6">
                    @error('registro')
                        <x-portal.alerta tipo="error">{{ $message }}</x-portal.alerta>
                    @enderror

                    <fieldset class="flex flex-col gap-3">
                        <legend class="mb-3 flex items-center gap-2.5 font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-tinta text-[13px] text-invertido">1</span>¿Qué pagaste?</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-portal.seleccion nombre="concepto_id" etiqueta="Concepto" :opciones="$conceptos" vacio="Elige el concepto que pagaste" vivo />
                            @if ($criterios['nivel'])
                                <x-portal.seleccion nombre="nivel" etiqueta="Nivel que pagaste" :opciones="$niveles" vacio="Elige el nivel" vivo />
                            @endif
                            @if ($criterios['programa'])
                                <x-portal.seleccion nombre="programa_id" etiqueta="Programa" :opciones="$programas" vacio="Ninguno en particular" ayuda="Elígelo solo si pagaste la tarifa de un programa, por ejemplo Posgrado." vivo />
                            @endif
                            <x-portal.campo nombre="monto" etiqueta="Monto pagado (S/)" inputmode="decimal" autocomplete="off"
                                :ayuda="$recargo === null ? 'Se completa con la tarifa vigente del concepto.' : 'Incluye el recargo de '.$recargo.' % por matrícula extemporánea.'" required />
                        </div>
                    </fieldset>

                    <hr class="border-separador">
                    <fieldset class="flex flex-col gap-3">
                        <legend class="mb-3 flex items-center gap-2.5 font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-tinta text-[13px] text-invertido">2</span>¿Cómo pagaste?</legend>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <x-portal.seleccion nombre="medio_pago_id" etiqueta="Medio de pago" :opciones="$mediosDePago" vacio="Elige cómo pagaste" />
                            <x-portal.fecha nombre="fecha_pago" etiqueta="Fecha de pago" :max="$hoy" />
                            <x-portal.campo nombre="numero_operacion" etiqueta="N.° de recibo u operación" autocomplete="off" maxlength="40" placeholder="Ej.: 00482193" required />
                        </div>
                    </fieldset>

                    <hr class="border-separador">
                    <fieldset class="flex flex-col gap-3">
                        <legend class="mb-3 flex items-center gap-2.5 font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-tinta text-[13px] text-invertido">3</span>Adjunta tu recibo</legend>
                        <x-portal.archivo nombre="recibo" etiqueta="Recibo escaneado" acepta="image/jpeg,image/png,application/pdf"
                            :formatos="'JPG, PNG o PDF · hasta '.$reciboMaximoMb.' MB'" />
                    </fieldset>

                    <div class="flex flex-wrap gap-2">
                        <x-portal.boton tamano="compacto" wire:loading.attr="disabled" wire:target="registrar,recibo">Registrar recibo</x-portal.boton>
                        <x-portal.boton type="button" variante="secundario" tamano="compacto" wire:click="cancelarRegistro">Cancelar</x-portal.boton>
                    </div>
                </div>

                <aside class="flex flex-col gap-3 rounded-interna bg-lienzo p-4 text-[13.5px] lg:sticky lg:top-4">
                    <h3 class="font-semibold">Resumen</h3>
                    <dl class="flex flex-col gap-2">
                        <div class="flex justify-between gap-3"><dt class="text-apagado">Concepto</dt><dd class="text-right font-medium">{{ $conceptos[$concepto_id] ?? '—' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-apagado">Medio</dt><dd class="text-right font-medium">{{ $mediosDePago[$medio_pago_id] ?? '—' }}</dd></div>
                        <div class="flex items-baseline justify-between gap-3 border-t border-separador pt-2"><dt class="text-apagado">Monto</dt><dd class="text-[22px] font-semibold tabular-nums">S/ {{ $monto !== '' ? $monto : '0.00' }}</dd></div>
                    </dl>
                    <p class="text-secundario">Después de registrarlo, lleva la boleta original al CILN para que lo validen. Verás el resultado aquí.</p>
                </aside>
            </form>
        </x-portal.tarjeta>
    @endif

    <x-portal.tarjeta titulo="Recibos registrados"
        descripcion="Mientras un pago esté pendiente, lleva la boleta original al CILN para validarla.">
        @if ($pagos->isEmpty())
            <x-portal.vacio titulo="Todavía no registraste pagos." icono="heroicon-o-banknotes">
                Cuando registres un recibo, aparecerá aquí con su estado.
            </x-portal.vacio>
        @else
            <ul role="list" class="flex flex-col divide-y divide-separador">
                @foreach ($pagos as $pago)
                    <li wire:key="pago-{{ $pago->ulid }}" class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3.5">
                            <x-portal.icono-de-acceso :icono="match ($pago->estado) { EstadoPago::Validado => 'heroicon-o-check', EstadoPago::Rechazado => 'heroicon-o-x-mark', EstadoPago::Anulado => 'heroicon-o-no-symbol', EstadoPago::Pendiente => 'heroicon-o-clock' }"
                                :color="match ($pago->estado) { EstadoPago::Validado => 'verde', EstadoPago::Rechazado => 'rojo', EstadoPago::Anulado => 'marino', EstadoPago::Pendiente => 'ambar' }" />
                            <div class="flex min-w-0 flex-col">
                                <span class="font-semibold">{{ $pago->concepto->nombre }}</span>
                                <span class="text-[13px] text-secundario">Op. N.° <span class="tabular-nums">{{ $pago->numero_operacion }}</span> · {{ $pago->medioDePago->nombre }} · <span class="tabular-nums">{{ $pago->fecha_pago->format('d/m/Y') }}</span></span>
                                @if ($pago->motivo_rechazo)
                                    <span class="mt-1.5 rounded-interna bg-rojo-fondo px-2.5 py-1.5 text-[13px] text-rojo-texto">Motivo del rechazo: {{ $pago->motivo_rechazo }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-4 pl-[58px] sm:pl-0">
                            <span class="text-[18px] font-semibold whitespace-nowrap tabular-nums">S/ {{ $pago->monto }}</span>
                            <x-portal.insignia :color="$pago->estado->color()">{{ $pago->estado->etiqueta() }}</x-portal.insignia>
                            <a href="{{ route('estudiante.pagos.recibo', $pago) }}" target="_blank" rel="noopener" class="enlace inline-flex items-center gap-1 text-[14px] whitespace-nowrap">
                                <x-heroicon-o-eye aria-hidden="true" class="size-4" />Ver recibo<span class="sr-only"> de la operación {{ $pago->numero_operacion }}</span>
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-portal.tarjeta>
</div>
