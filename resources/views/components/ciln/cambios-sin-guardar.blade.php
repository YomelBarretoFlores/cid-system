@props(['actual', 'base', 'numerico' => false, 'sinGuardar' => null, 'aviso' => ''])
{{-- Compares two Livewire properties on the client, so marking a change never waits for the server. --}}
<div {{ $attributes }}
    x-data="{
        actual: @js($actual),
        base: @js($base),
        numerico: @js($numerico),
        sinGuardar: @js($sinGuardar),
        aviso: @js($aviso),
        normalizar(valor) {
            const texto = String(valor ?? '').trim().replace(',', '.');
            const numero = Number(texto);
            return this.numerico && texto !== '' && ! Number.isNaN(numero) ? String(numero) : texto;
        },
        leer(origen, ruta) {
            return ruta.reduce((nodo, clave) => nodo?.[clave], this.$wire[origen]);
        },
        cambiada(...ruta) {
            return this.normalizar(this.leer(this.actual, ruta)) !== this.normalizar(this.leer(this.base, ruta));
        },
        rutas(nodo, ruta = []) {
            return typeof nodo === 'object' && nodo !== null ? Object.entries(nodo).flatMap(([clave, valor]) => this.rutas(valor, [...ruta, clave])) : [ruta];
        },
        get cambios() {
            return this.rutas(this.$wire[this.actual]).filter((ruta) => this.cambiada(...ruta)).length;
        },
        get nuncaGuardado() {
            return this.sinGuardar !== null && this.$wire[this.sinGuardar] === true;
        },
        get pendientes() {
            return this.cambios + (this.nuncaGuardado ? 1 : 0);
        },
        get texto() {
            if (this.cambios === 0) {
                return this.nuncaGuardado ? this.aviso : '';
            }
            return this.cambios === 1 ? '1 cambio sin guardar' : this.cambios + ' cambios sin guardar';
        },
        destino: null,
        libre: false,
        pedir(accion) {
            this.destino = accion;
            this.$dispatch('open-modal', { id: 'cambios-sin-guardar' });
        },
        salir() {
            const accion = this.destino;
            this.destino = null;
            this.$dispatch('close-modal', { id: 'cambios-sin-guardar' });
            accion?.();
        },
        seguir() {
            this.destino = null;
            this.$dispatch('close-modal', { id: 'cambios-sin-guardar' });
        },
        navegar(evento) {
            if (this.libre || this.pendientes === 0) {
                return;
            }
            evento.preventDefault();
            const url = evento.detail.url.href ?? String(evento.detail.url);
            this.pedir(() => {
                this.libre = true;
                Livewire.navigate(url);
            });
        },
    }"
    x-on:beforeunload.window="if (pendientes > 0) { $event.preventDefault(); $event.returnValue = ''; }"
    x-on:livewire:navigate.window="navegar($event)">
    {{ $slot }}

    <x-filament::modal id="cambios-sin-guardar" teleport="body" width="sm" :close-button="false" :close-by-clicking-away="false" heading="Tienes cambios sin guardar" description="Si sales ahora, se perderán los cambios que no guardaste.">
        <x-slot name="footer">
            <div class="flex flex-wrap justify-end gap-3">
                <x-filament::button color="gray" x-on:click="seguir()">Seguir editando</x-filament::button>
                <x-filament::button color="danger" x-on:click="salir()">Salir sin guardar</x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>
</div>
