const MARGEN_DE_REVELADO = '0px 0px -10% 0px';

const quieto = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window);

const alVerse = (elementos, accion) => {
    const observador = new IntersectionObserver(
        (entradas) => {
            entradas.forEach((entrada) => {
                if (entrada.isIntersecting) {
                    observador.unobserve(entrada.target);
                    accion(entrada.target);
                }
            });
        },
        { rootMargin: MARGEN_DE_REVELADO },
    );

    elementos.forEach((elemento) => observador.observe(elemento));

    return observador;
};

// Fades up every [data-revelar] and opens every [data-cortina] photograph inside as it scrolls into view; without this component the content stays visible.
export const revelar = () => ({
    init() {
        if (quieto()) {
            return;
        }

        this.$el.classList.add('js-movimiento');
        this.observador = alVerse([...this.$el.querySelectorAll('[data-revelar], [data-cortina]')], (elemento) => elemento.classList.add('revelado'));
    },

    destroy() {
        this.observador?.disconnect();
    },
});
