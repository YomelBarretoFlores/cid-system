import { puntosDeTierra, vector } from './tierra';

const HUARAZ = vector(-9.53, -77.53);
const RADIO = 0.41; // of the canvas side; the rest leaves room for the arcs
const ALTURA_DEL_ARCO = 0.32;
const DESVIO_DE_LA_MIRADA = 0.5;
const PASOS_DEL_ARCO = 56;
const INCLINACION_MAXIMA = 1.1;

const interpolar = (a, b, t) => {
    const angulo = Math.acos(Math.min(1, Math.max(-1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2])));

    if (angulo < 1e-4) {
        return a;
    }

    const [ka, kb] = [Math.sin((1 - t) * angulo) / Math.sin(angulo), Math.sin(t * angulo) / Math.sin(angulo)];

    return a.map((valor, eje) => ka * valor + kb * b[eje]);
};

// The view centres near the middle of the way from Huaraz to the place, moved south of the route: from straight above it the arc would look like a flat line.
const mirada = (lugar) => {
    const [x, y, z] = interpolar(HUARAZ, lugar, 0.55);
    const normal = [HUARAZ[1] * lugar[2] - HUARAZ[2] * lugar[1], HUARAZ[2] * lugar[0] - HUARAZ[0] * lugar[2], HUARAZ[0] * lugar[1] - HUARAZ[1] * lugar[0]];
    const largo = Math.hypot(...normal);

    if (largo < 1e-4) {
        return [x, y, z];
    }

    const lado = ((normal[1] > 0 ? -1 : 1) * DESVIO_DE_LA_MIRADA) / largo;
    const punto = [x + normal[0] * lado, y + normal[1] * lado, z + normal[2] * lado];
    const modulo = Math.hypot(...punto);

    return punto.map((valor) => valor / modulo);
};

// Meridians and parallels every 30°, as short segments.
const reticula = () => {
    const lineas = [];

    for (let longitud = -180; longitud < 180; longitud += 30) {
        lineas.push(Array.from({ length: 31 }, (_, i) => vector(-75 + i * 5, longitud)));
    }
    for (let latitud = -60; latitud <= 60; latitud += 30) {
        lineas.push(Array.from({ length: 73 }, (_, i) => vector(latitud, -180 + i * 5)));
    }

    return lineas;
};

const suavizar = (t) => 1 - (1 - t) ** 3;

// Draws a dotted globe in perspective on a 2D canvas: no WebGL and no library, so it stays light on phones.
export default class Globo {
    constructor(lienzo, lugares) {
        this.lienzo = lienzo;
        this.contexto = lienzo.getContext('2d');
        this.tierra = puntosDeTierra();
        this.reticula = reticula();
        this.impulso = [0, 0];
        this.lugares = lugares.map(([latitud, longitud]) => vector(latitud, longitud));
        this.giro = -0.6;
        this.inclinacion = 0;
        this.activo = 0;
        this.avance = 1;
        this.colores = this.leerColores();
        this.medir();
    }

    leerColores() {
        const estilo = getComputedStyle(this.lienzo);

        return Object.fromEntries(
            ['dorado-500', 'celeste-200', 'real-600', 'real-500', 'marino-950'].map((nombre) => [nombre, estilo.getPropertyValue(`--color-${nombre}`).trim()]),
        );
    }

    medir() {
        const densidad = Math.min(window.devicePixelRatio || 1, 2);
        this.lado = this.lienzo.clientWidth;
        this.lienzo.width = this.lienzo.height = Math.round(this.lado * densidad);
        this.contexto.setTransform(densidad, 0, 0, densidad, 0, 0);
    }

    apuntar(indice, inmediato = false) {
        const [x, y, z] = mirada(this.lugares[indice]);
        this.activo = indice;
        this.avance = inmediato ? 1 : 0;
        this.destino = { giro: Math.atan2(x, z), inclinacion: Math.asin(y) };

        if (inmediato) {
            Object.assign(this, this.destino);
            this.destino = null;
        }
    }

    sujetar(sujeto, sinInercia = false) {
        this.sujeto = sujeto;

        if (sujeto || sinInercia) {
            this.impulso = [0, 0];
        }
    }

    girar(dx, dy) {
        this.destino = null;
        this.impulso = [dx, dy];
        this.mover(dx, dy);
    }

    mover(dx, dy) {
        this.giro -= dx / (this.lado * RADIO);
        this.inclinacion = Math.min(INCLINACION_MAXIMA, Math.max(-INCLINACION_MAXIMA, this.inclinacion + dy / (this.lado * RADIO)));
    }

    avanzar(segundos) {
        this.avance = Math.min(1, this.avance + segundos / 1.4);

        if (!this.destino) {
            this.seguirElImpulso(segundos);

            return;
        }

        this.impulso = [0, 0];
        const parte = 1 - Math.exp(-segundos * 3.2);
        const vuelta = Math.atan2(Math.sin(this.destino.giro - this.giro), Math.cos(this.destino.giro - this.giro));
        this.giro += vuelta * parte;
        this.inclinacion += (this.destino.inclinacion - this.inclinacion) * parte;

        if (Math.abs(vuelta) < 0.002 && Math.abs(this.destino.inclinacion - this.inclinacion) < 0.002) {
            this.destino = null;
        }
    }

    // After a drag the globe keeps turning and slows down, like a real one.
    seguirElImpulso(segundos) {
        if (this.sujeto) {
            return;
        }

        const freno = Math.exp(-segundos * 2.6);
        this.impulso = this.impulso.map((valor) => (Math.abs(valor) < 0.05 ? 0 : valor * freno));
        this.mover(...this.impulso);
    }

    enReposo() {
        return !this.destino && this.impulso.every((valor) => valor === 0) && this.avance === 1;
    }

    proyectar([x, y, z]) {
        const lateral = x * this.coseno - z * this.seno;
        const fondo = x * this.seno + z * this.coseno;
        const alto = y * this.cosenoAlto - fondo * this.senoAlto;
        const cercania = y * this.senoAlto + fondo * this.cosenoAlto;
        const escala = this.radio * (1 + cercania * 0.08);

        return [this.lado / 2 + lateral * escala, this.lado / 2 - alto * escala, cercania, Math.hypot(lateral, alto)];
    }

    dibujar(tiempo = 0) {
        const { contexto: c, lado, colores } = this;
        this.radio = lado * RADIO;
        [this.seno, this.coseno] = [Math.sin(this.giro), Math.cos(this.giro)];
        [this.senoAlto, this.cosenoAlto] = [Math.sin(this.inclinacion), Math.cos(this.inclinacion)];
        c.clearRect(0, 0, lado, lado);
        this.dibujarEsfera();

        this.dibujarReticula();

        c.fillStyle = colores['celeste-200'];
        for (const punto of this.tierra) {
            const [x, y, cercania] = this.proyectar(punto);
            // The far side shows faintly through the sphere, which gives it depth.
            c.globalAlpha = cercania > 0 ? 0.35 + cercania * 0.65 : 0.1;
            c.beginPath();
            c.arc(x, y, (0.7 + Math.max(0, cercania) * 1.05) * (lado / 460), 0, 7);
            c.fill();
        }
        c.globalAlpha = 1;

        this.dibujarArco(tiempo);
        this.dibujarMarca(HUARAZ, 0.011, 1);
        this.dibujarPulso(tiempo);
    }

    dibujarEsfera() {
        const { contexto: c, lado, radio, colores } = this;
        const centro = lado / 2;
        const borde = radio * 1.02;

        const halo = c.createRadialGradient(centro, centro, borde * 0.96, centro, centro, borde * 1.17);
        halo.addColorStop(0, colores['real-500']);
        halo.addColorStop(1, 'transparent');
        c.globalAlpha = 0.4;
        c.fillStyle = halo;
        c.fillRect(0, 0, lado, lado);
        c.globalAlpha = 1;

        const volumen = c.createRadialGradient(centro - borde * 0.38, centro - borde * 0.45, borde * 0.05, centro, centro, borde);
        volumen.addColorStop(0, colores['real-500']);
        volumen.addColorStop(0.45, colores['real-600']);
        volumen.addColorStop(1, colores['marino-950']);
        c.fillStyle = volumen;
        c.beginPath();
        c.arc(centro, centro, borde, 0, 7);
        c.fill();
    }

    dibujarReticula() {
        const { contexto: c } = this;
        c.strokeStyle = this.colores['celeste-200'];
        c.lineWidth = 0.6;
        c.globalAlpha = 0.16;
        c.beginPath();

        for (const linea of this.reticula) {
            let anterior = false;

            for (const punto of linea) {
                const [x, y, cercania] = this.proyectar(punto);
                const visible = cercania > 0;
                c[visible && anterior ? 'lineTo' : 'moveTo'](x, y);
                anterior = visible;
            }
        }
        c.stroke();
        c.globalAlpha = 1;
    }

    puntoDelArco(t) {
        const altura = 1 + ALTURA_DEL_ARCO * Math.sin(Math.PI * t);

        return this.proyectar(interpolar(HUARAZ, this.lugares[this.activo], t).map((valor) => valor * altura));
    }

    // Where each flag goes on the screen, for the elements laid over the canvas.
    marcas() {
        return this.lugares.map((lugar) => {
            const [x, y, cercania] = this.proyectar(lugar);

            return { x, y, cercania };
        });
    }

    dibujarArco(tiempo) {
        const { contexto: c, colores } = this;
        const hasta = Math.round(PASOS_DEL_ARCO * suavizar(this.avance));
        let anterior = null;
        c.strokeStyle = colores['dorado-500'];
        c.lineWidth = Math.max(1.5, this.lado * 0.006);
        c.lineCap = 'round';
        c.beginPath();

        for (let paso = 0; paso <= hasta; paso++) {
            const t = paso / PASOS_DEL_ARCO;
            const [x, y, cercania, distancia] = this.puntoDelArco(t);
            const visible = cercania > 0 || distancia > 1.02;

            if (visible && anterior) {
                c.lineTo(x, y);
            } else if (visible) {
                c.moveTo(x, y);
            }
            anterior = visible;
        }
        c.stroke();

        if (tiempo && this.avance === 1) {
            this.dibujarDestello((tiempo / 1900) % 1);
        }
    }

    dibujarDestello(t) {
        const { contexto: c, lado } = this;

        for (let cola = 0; cola < 9; cola++) {
            const [x, y, cercania, distancia] = this.puntoDelArco(Math.max(0, t - cola * 0.012));

            if (cercania > 0 || distancia > 1.02) {
                c.globalAlpha = (1 - cola / 9) * Math.min(1, (1 - t) * 6);
                c.fillStyle = '#fff';
                c.beginPath();
                c.arc(x, y, lado * (0.009 - cola * 0.0007), 0, 7);
                c.fill();
            }
        }
        c.globalAlpha = 1;
    }

    dibujarMarca(lugar, tamano, opacidad) {
        const [x, y, cercania] = this.proyectar(lugar);

        if (cercania <= 0.03) {
            return;
        }

        const { contexto: c } = this;
        c.globalAlpha = opacidad;
        c.fillStyle = this.colores['dorado-500'];
        c.beginPath();
        c.arc(x, y, Math.max(2, this.lado * tamano), 0, 7);
        c.fill();
        c.globalAlpha = 1;
    }

    dibujarPulso(tiempo) {
        if (this.avance < 0.85) {
            return;
        }

        const lugar = this.lugares[this.activo];
        const [x, y, cercania] = this.proyectar(lugar);
        this.dibujarMarca(lugar, 0.015, 1);

        if (cercania > 0.03) {
            const { contexto: c } = this;
            const fase = tiempo ? (tiempo / 1600) % 1 : 0.5;
            c.globalAlpha = 1 - fase;
            c.strokeStyle = this.colores['dorado-500'];
            c.lineWidth = 2;
            c.beginPath();
            c.arc(x, y, this.lado * (0.015 + fase * 0.04), 0, 7);
            c.stroke();
            c.globalAlpha = 1;
        }
    }
}
