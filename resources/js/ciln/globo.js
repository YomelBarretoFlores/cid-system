const PAUSA_ENTRE_IDIOMAS = 4800;
const DESTELLO_TRAS_ELEGIR = 4800;

// The languages globe: it tours the places on its own until the visitor chooses one, drags it or pauses it. The drawing code loads only when the section is near.
export default (idiomas, inicial) => ({
    activo: inicial,
    recorriendo: false,
    listo: false,

    init() {
        this.quieto = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        this.cercania = new IntersectionObserver(([entrada]) => this.alCambiarVista(entrada.isIntersecting), { rootMargin: '200px' });
        this.cercania.observe(this.$refs.lienzo);
        this.medida = new ResizeObserver(() => this.remedir());
        this.medida.observe(this.$refs.lienzo);
    },

    destroy() {
        this.cercania.disconnect();
        this.medida.disconnect();
        this.detener();
    },

    async alCambiarVista(visible) {
        this.visible = visible;

        if (!visible) {
            this.detener();

            return;
        }

        if (!this.cargando) {
            this.cargando = import('./globo-dibujo');
            const { default: Globo } = await this.cargando;
            // Kept out of Alpine's reactive data: a proxy around every point would slow each frame.
            const globo = new Globo(
                this.$refs.lienzo,
                idiomas.map(({ coordenadas }) => coordenadas),
            );
            this.globo = () => globo;
            globo.apuntar(this.activo, true);
            this.listo = true;
            this.recorriendo = !this.quieto;
        }

        if (this.globo && this.visible) {
            this.pintar();
        }
    },

    remedir() {
        if (this.globo) {
            this.globo().medir();
            this.dibujar(0);
        }
    },

    dibujar(tiempo) {
        const globo = this.globo();
        globo.dibujar(tiempo);

        globo.marcas().forEach(({ x, y, cercania }, indice) => {
            const { style, dataset } = this.$refs.marcas.children[indice];
            const activa = indice === this.activo;
            style.visibility = cercania > 0.05 ? 'visible' : 'hidden';
            style.pointerEvents = cercania > 0.05 ? 'auto' : 'none';
            style.zIndex = activa ? 2 : 1;
            style.opacity = activa ? 1 : Math.min(1, 0.35 + cercania);
            style.transform = `translate(${x.toFixed(1)}px, ${y.toFixed(1)}px) translate(-50%, ${activa ? '-155%' : '-50%'}) scale(${activa ? 1 : 0.8})`;
            activa ? (dataset.activa = '') : delete dataset.activa;
        });
    },

    pintar() {
        cancelAnimationFrame(this.cuadro);
        let anterior = performance.now();
        this.desdeElCambio ??= anterior;

        const cuadro = (ahora) => {
            const globo = this.globo();
            globo.avanzar(Math.min(0.05, (ahora - anterior) / 1000));
            anterior = ahora;

            if (this.recorriendo && ahora - this.desdeElCambio > PAUSA_ENTRE_IDIOMAS) {
                this.mostrar((this.activo + 1) % idiomas.length);
            }

            // Nothing keeps moving for long once the tour stops: the light on the route fades with the choice and the loop ends.
            const animado = !this.quieto && (this.recorriendo || ahora - this.desdeElCambio < DESTELLO_TRAS_ELEGIR);
            this.dibujar(animado ? ahora : 0);

            if (animado || this.previo || !globo.enReposo()) {
                this.cuadro = requestAnimationFrame(cuadro);
            }
        };
        this.cuadro = requestAnimationFrame(cuadro);
    },

    detener() {
        cancelAnimationFrame(this.cuadro);
        this.desdeElCambio = null;
    },

    mostrar(indice) {
        this.activo = indice;
        this.desdeElCambio = performance.now();
        this.globo?.().apuntar(indice, this.quieto);
    },

    elegir(indice) {
        this.recorriendo = false;
        this.mostrar(indice);

        if (this.globo) {
            this.pintar();
        }
    },

    alternar() {
        this.recorriendo = !this.recorriendo;

        if (this.recorriendo) {
            this.mostrar((this.activo + 1) % idiomas.length);
            this.pintar();
        }
    },

    tomar(evento) {
        if (!this.globo) {
            return;
        }

        this.recorriendo = false;
        this.previo = [evento.clientX, evento.clientY];
        this.globo().sujetar(true);
        evento.target.setPointerCapture(evento.pointerId);
        this.pintar();
    },

    arrastrar(evento) {
        if (!this.previo) {
            return;
        }

        this.globo().girar(evento.clientX - this.previo[0], evento.clientY - this.previo[1]);
        this.previo = [evento.clientX, evento.clientY];
    },

    soltar() {
        this.previo = null;
        this.globo?.().sujetar(false, this.quieto);
    },
});
