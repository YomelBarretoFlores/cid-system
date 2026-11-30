@props(['actual', 'base', 'numerico' => false])
{{-- Compares two Livewire properties on the client, so marking a change never waits for the server. --}}
<div {{ $attributes }}
    x-data="{
        actual: @js($actual),
        base: @js($base),
        numerico: @js($numerico),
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
        get pendientes() {
            return this.rutas(this.$wire[this.actual]).filter((ruta) => this.cambiada(...ruta)).length;
        },
        get texto() {
            return this.pendientes === 0 ? '' : this.pendientes === 1 ? '1 cambio sin guardar' : this.pendientes + ' cambios sin guardar';
        },
        confirmar() {
            return this.pendientes === 0 || window.confirm('Tienes cambios sin guardar. ¿Salir sin guardar?');
        },
    }"
    x-on:beforeunload.window="if (pendientes > 0) { $event.preventDefault(); $event.returnValue = ''; }"
    x-on:livewire:navigate.window="if (! confirmar()) { $event.preventDefault(); }">
    {{ $slot }}
</div>
