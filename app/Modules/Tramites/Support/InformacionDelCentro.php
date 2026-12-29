<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use Illuminate\Support\Str;

// What the CILN has officially published (course list of December 2026, fee and requirement posters). The home shows
// the programs, languages, schedules and fees below only while the catalogs of the system are empty.
final class InformacionDelCentro
{
    public const string MES = 'diciembre de 2026';

    public const string FUT = 'documentos/fut-centro-de-idiomas.pdf';

    /** @var list<array{nombre: string, ciclos: array{int, int, int}|null, saludo: string, foto: string, lugar: string, coordenadas: array{float, float}}> cycles of the basic, intermediate and advanced levels */
    public const array IDIOMAS = [
        ['nombre' => 'Inglés', 'ciclos' => [10, 10, 6], 'saludo' => 'Hello', 'foto' => 'images/portada/idiomas/ingles.webp', 'lugar' => 'Estados Unidos', 'coordenadas' => [39.0, -98.0]],
        ['nombre' => 'Francés', 'ciclos' => [6, 6, 6], 'saludo' => 'Bonjour', 'foto' => 'images/portada/idiomas/frances.webp', 'lugar' => 'Francia', 'coordenadas' => [48.9, 2.4]],
        ['nombre' => 'Italiano', 'ciclos' => [4, 4, 4], 'saludo' => 'Ciao', 'foto' => 'images/portada/idiomas/italiano.webp', 'lugar' => 'Italia', 'coordenadas' => [41.9, 12.5]],
        ['nombre' => 'Portugués', 'ciclos' => [6, 6, 6], 'saludo' => 'Olá', 'foto' => 'images/portada/idiomas/portugues.webp', 'lugar' => 'Brasil', 'coordenadas' => [-15.8, -47.9]],
        ['nombre' => 'Quechua ancashino', 'ciclos' => [6, 6, 6], 'saludo' => 'Nuestra lengua está viva', 'foto' => 'images/portada/idiomas/quechua.webp', 'lugar' => 'Áncash, Perú', 'coordenadas' => [-9.53, -77.53]],
        ['nombre' => 'Alemán', 'ciclos' => [6, 6, 6], 'saludo' => 'Hallo', 'foto' => 'images/portada/idiomas/aleman.webp', 'lugar' => 'Alemania', 'coordenadas' => [52.5, 13.4]],
        ['nombre' => 'Japonés', 'ciclos' => null, 'saludo' => 'Konnichiwa', 'foto' => 'images/portada/idiomas/japones.webp', 'lugar' => 'Japón', 'coordenadas' => [35.7, 139.7]],
    ];

    /** @var array<string, list<array{string, string, string}>> level, hours and modality of each group */
    public const array HORARIOS = [
        'Inglés' => [
            ['Básico I', '8:00 a. m. – 9:30 a. m.', 'Presencial'],
            ['Básico I', '6:30 p. m. – 8:00 p. m.', 'Presencial'],
            ['Básico III', '8:00 p. m. – 9:30 p. m.', 'Presencial'],
            ['Básico IV', '8:00 a. m. – 9:30 a. m.', 'Presencial'],
            ['Básico IV', '6:30 p. m. – 8:00 p. m.', 'Presencial'],
            ['Básico V', '8:00 p. m. – 9:30 p. m.', 'Presencial'],
            ['Básico VIII', '8:00 p. m. – 9:30 p. m.', 'Presencial'],
            ['Básico IX', '8:00 a. m. – 9:30 a. m.', 'Presencial'],
            ['Básico IX', '6:30 p. m. – 8:00 p. m.', 'Presencial'],
            ['Básico X', '8:00 a. m. – 9:30 a. m.', 'Presencial'],
            ['Básico X', '8:00 p. m. – 9:30 p. m.', 'Presencial'],
            ['Intermedio I', '6:30 p. m. – 8:00 p. m.', 'Presencial'],
            ['Intermedio III', '6:30 p. m. – 8:00 p. m.', 'Virtual'],
            ['Avanzado I', '6:30 p. m. – 8:00 p. m.', 'Presencial'],
            ['Avanzado II', '8:30 p. m. – 9:30 p. m.', 'Virtual'],
        ],
        'Inglés para niños' => [
            ['Básico XII', '5:00 p. m. – 6:30 p. m.', 'Presencial'],
            ['Intermedio X', '3:30 p. m. – 5:00 p. m.', 'Presencial'],
        ],
        'Francés' => [
            ['Básico', '5:00 p. m. – 6:30 p. m.', 'Virtual'],
            ['Intermedio', '5:00 p. m. – 6:30 p. m.', 'Virtual'],
            ['Avanzado', '5:00 p. m. – 6:30 p. m.', 'Virtual'],
        ],
        'Italiano' => [['Básico I', '8:00 p. m. – 9:30 p. m.', 'Virtual']],
        'Quechua ancashino' => [
            ['Básico II', '8:00 p. m. – 9:30 p. m.', 'Virtual'],
            ['Básico IV', '6:30 p. m. – 8:00 p. m.', 'Virtual'],
        ],
    ];

    /** @var array<string, string> the December cycle, as its academic calendar states it */
    public const array FECHAS_DEL_CICLO = [
        'Matrícula' => '24 al 30 de noviembre',
        'Inicio de clases' => '24 de noviembre',
        'Examen parcial' => '7 de diciembre',
        'Examen final' => '22 de diciembre',
    ];

    /** @var list<array{nombre: string, para: string, inicio: string|null, datos: array<string, string>, primerMes: string}> */
    public const array PROGRAMAS = [
        [
            'nombre' => 'Inglés básico, ciclo regular',
            'para' => 'Una hora y media por día, de lunes a viernes.',
            'inicio' => '2027-01-04',
            'datos' => ['Días' => 'Lunes a viernes', 'Horario' => '8:00 a 9:30 a. m. o 6:30 a 8:00 p. m.', 'Duración del nivel' => '10 meses', 'Modalidad' => 'Presencial', 'Matrícula' => 'S/ 20.00', 'Pensión mensual' => 'S/ 100.00'],
            'primerMes' => 'S/ 120.00',
        ],
        [
            'nombre' => 'Inglés básico, ciclo acelerado',
            'para' => 'El nivel básico en la mitad del tiempo, los fines de semana.',
            'inicio' => '2027-01-09',
            'datos' => ['Días' => 'Sábados y domingos', 'Horario' => '8:00 a. m. a 3:30 p. m.', 'Duración del nivel' => '5 meses', 'Modalidad' => 'Presencial', 'Matrícula' => 'S/ 20.00', 'Pensión mensual' => 'S/ 200.00'],
            'primerMes' => 'S/ 220.00',
        ],
        [
            'nombre' => 'Idiomas para posgrado',
            'para' => 'Inglés e italiano para el requisito de idioma de maestrías y doctorados.',
            'inicio' => null,
            'datos' => ['Días' => 'Lunes a viernes; inglés intermedio, sábados y domingos', 'Horario' => '7:00 a 10:00 p. m., de lunes a viernes', 'Duración del nivel' => '3 meses', 'Modalidad' => 'Virtual, con clases en vivo', 'Matrícula' => 'S/ 50.00', 'Pensión mensual' => 'S/ 240.00'],
            'primerMes' => 'S/ 290.00',
        ],
    ];

    public const string LUGAR_DE_PAGO = 'Pague en la Tesorería del local central de la UNASAM: Av. Centenario N.° 200, Independencia, Huaraz.';

    public const string NOTA_MINIMA = '15';

    public const string WHATSAPP = '903 317 433';

    public const string ENLACE_DE_WHATSAPP = 'https://wa.me/51903317433';

    /** @var array<string, list<array{string, string}>> */
    public const array COSTOS = [
        'Estudios' => [
            ['Matrícula', 'S/ 20.00'],
            ['Pensión mensual, ciclo regular', 'S/ 100.00'],
            ['Pensión mensual, ciclo acelerado', 'S/ 200.00'],
            ['Matrícula extemporánea', '20 % de recargo'],
        ],
        'Constancias y certificados' => [
            ['Constancia de notas, por nivel', 'S/ 20.00'],
            ['Certificado, nivel básico', 'S/ 50.00'],
            ['Certificado, nivel intermedio', 'S/ 60.00'],
            ['Certificado, nivel avanzado', 'S/ 70.00'],
        ],
        'Exámenes' => [
            ['Clasificación o reclasificación', 'S/ 40.00'],
            ['Suficiencia de pregrado, por nivel', 'S/ 200.00'],
            ['Suficiencia de posgrado, por nivel', 'S/ 320.00'],
        ],
        'Posgrado' => [
            ['Matrícula', 'S/ 50.00'],
            ['Pensión mensual', 'S/ 240.00'],
            ['Acreditación, por nivel', 'S/ 50.00'],
            ['Certificado, nivel básico', 'S/ 100.00'],
            ['Certificado, nivel intermedio', 'S/ 110.00'],
            ['Certificado, nivel avanzado', 'S/ 120.00'],
        ],
    ];

    private const string AVISO_DE_SUFICIENCIA = 'Escriba correctamente su celular y su correo en el FUT: el centro le avisará la fecha por llamada desde su teléfono fijo.';

    /** @var array<string, list<array{nombre: string, para: string, requisitos: list<string>, costo: string, aviso?: string}>> */
    public const array TRAMITES = [
        'Constancias y certificados' => [
            ['nombre' => 'Constancia de notas', 'para' => 'Paso 1. Acredita las notas de los ciclos aprobados de un nivel.', 'requisitos' => ['FUT', 'Copia simple del DNI, legible', 'Recibo de pago'], 'costo' => 'S/ 20.00 por nivel'],
            ['nombre' => 'Certificado de estudios', 'para' => 'Paso 2. Acredita la culminación de un nivel; se solicita con la constancia de notas ya emitida.', 'requisitos' => ['FUT', 'Copia de la constancia de notas del nivel', 'Copia simple del DNI, legible', '2 fotografías tamaño carné por nivel, con terno y fondo blanco', 'Recibo de pago'], 'costo' => 'Básico S/ 50.00 · Intermedio S/ 60.00 · Avanzado S/ 70.00'],
        ],
        'Posgrado' => [
            ['nombre' => 'Acreditación para posgrado', 'para' => 'Paso 1. Para los grados de maestría y doctorado.', 'requisitos' => ['FUT, indicando la mención del grado de maestría o doctorado', 'Copia simple del DNI, legible', 'Recibo de pago'], 'costo' => 'S/ 50.00 por nivel'],
            ['nombre' => 'Certificado de estudios para posgrado', 'para' => 'Paso 2. Se solicita con la acreditación ya emitida.', 'requisitos' => ['FUT', 'Copia de la acreditación', 'Copia simple del DNI, legible', '2 fotografías tamaño carné por nivel, a color, con terno y fondo blanco', 'Recibo de pago'], 'costo' => 'Básico S/ 100.00 · Intermedio S/ 110.00 · Avanzado S/ 120.00'],
        ],
        'Exámenes' => [
            ['nombre' => 'Examen de clasificación', 'para' => 'Para alumnos nuevos que ya conocen el idioma.', 'requisitos' => ['FUT', 'Recibo de pago', 'Copia de DNI'], 'costo' => 'S/ 40.00'],
            ['nombre' => 'Examen de reclasificación', 'para' => 'Para alumnos del centro que dejaron de estudiar dos meses o más.', 'requisitos' => ['FUT', 'Recibo de pago', 'Copia de DNI'], 'costo' => 'S/ 40.00'],
            ['nombre' => 'Examen de suficiencia, pregrado', 'para' => 'Para demostrar el dominio de un nivel sin cursarlo.', 'requisitos' => ['FUT', 'Recibo de pago', 'Copia de DNI'], 'costo' => 'S/ 200.00 por nivel', 'aviso' => self::AVISO_DE_SUFICIENCIA],
            ['nombre' => 'Examen de suficiencia, posgrado', 'para' => 'Para demostrar el dominio de un nivel exigido en maestrías y doctorados.', 'requisitos' => ['FUT', 'Recibo de pago', 'Copia de DNI'], 'costo' => 'S/ 320.00 por nivel', 'aviso' => self::AVISO_DE_SUFICIENCIA],
        ],
        'Otros' => [
            ['nombre' => 'Media beca', 'para' => 'Se solicita con el FUT. La oficina del centro informa sobre las modalidades.', 'requisitos' => ['FUT, indicando la modalidad de la beca'], 'costo' => 'Informes en la oficina'],
        ],
    ];

    /** @var list<array{fecha: string, titulo: string, detalle: string, enlace: string, accion: string}> */
    public const array COMUNICADOS = [
        ['fecha' => '22 de diciembre de 2026', 'titulo' => 'Inglés básico: inicio de clases en enero', 'detalle' => 'El ciclo regular empieza el lunes 4 de enero y el ciclo acelerado, el sábado 9 de enero. Ambos son presenciales.', 'enlace' => self::ENLACE_DE_WHATSAPP, 'accion' => 'Pedir informes por WhatsApp'],
        ['fecha' => '14 de diciembre de 2026', 'titulo' => 'La UNASAM establece una alianza con el Tecnológico de Monterrey', 'detalle' => 'La alianza con la universidad mexicana busca impulsar la innovación educativa.', 'enlace' => 'https://www.unasam.edu.pe', 'accion' => 'Noticias de la UNASAM'],
        ['fecha' => '2 de diciembre de 2026', 'titulo' => 'Nuevo sistema académico del Centro de Idiomas', 'detalle' => 'La matrícula, los pagos, las notas y los trámites se gestionan en línea. Se ingresa con el número de documento.', 'enlace' => '/ingresar', 'accion' => 'Ingresar al sistema'],
        ['fecha' => '24 de noviembre de 2026', 'titulo' => 'Inicio de clases y listado de cursos de diciembre', 'detalle' => 'Las clases del ciclo de diciembre empezaron el 24 de noviembre. El listado incluye grupos presenciales y virtuales.', 'enlace' => '#oferta', 'accion' => 'Ver el listado de cursos'],
        ['fecha' => '19 de noviembre de 2026', 'titulo' => 'Matrícula del ciclo de diciembre en siete idiomas', 'detalle' => 'Matrícula del 24 al 30 de noviembre: inglés, francés, italiano, portugués, quechua ancashino, alemán y japonés.', 'enlace' => 'https://www.facebook.com/Cidunasam', 'accion' => 'Ver en Facebook'],
    ];

    /** @var array<string, string> file under images/noticias/vacaciones-utiles-2026 => what the flyer is about; the first one is shown large */
    public const array AFICHES_DE_VACACIONES_UTILES = [
        'general' => 'siete idiomas para niñas y niños: inglés, francés, italiano, portugués, quechua ancashino, alemán y japonés',
        'ingles' => 'inglés',
        'frances' => 'francés',
        'italiano' => 'italiano',
        'portugues' => 'portugués',
        'quechua' => 'quechua',
        'aleman' => 'alemán',
        'japones' => 'japonés',
        'reto-en-familia' => 'reto en familia, cómo se dice «gato» en siete idiomas',
    ];

    /** @var array<string, string> */
    public const array REDES = [
        'Facebook' => 'https://www.facebook.com/Cidunasam',
        'Instagram' => 'https://www.instagram.com/centro_de_idiomas_unasam',
        'TikTok' => 'https://www.tiktok.com/@cid.unasam',
    ];

    /**
     * The center may register a language under a longer or shorter name ("Quechua", "Inglés británico"), so the first word decides.
     *
     * @return array{nombre: string, ciclos: array{int, int, int}|null, saludo: string, foto: string, lugar: string, coordenadas: array{float, float}}|null
     */
    public static function idioma(string $nombre): ?array
    {
        return array_find(self::IDIOMAS, fn (array $idioma): bool => self::raiz($idioma['nombre']) === self::raiz($nombre));
    }

    private static function raiz(string $nombre): string
    {
        return Str::lower(Str::before(Str::ascii($nombre).' ', ' '));
    }
}
