<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

use App\Modules\Tramites\Data\DatosDelCentro;

/**
 * What the CILN has officially published (course list of December 2026, fee and requirement posters). The home shows the schedules
 * and fees below only while the catalogs of the system are empty, and the rest until staff edit it in the panel.
 *
 * @phpstan-import-type Programa from DatosDelCentro
 * @phpstan-import-type TramiteExplicado from DatosDelCentro
 * @phpstan-import-type IdiomaAnunciado from DatosDelCentro
 */
final class InformacionDelCentro
{
    public const string MES = 'diciembre de 2026';

    public const string FUT = 'documentos/fut-centro-de-idiomas.pdf';

    /** @var list<IdiomaAnunciado> */
    public const array IDIOMAS = [
        ['nombre' => 'Inglés', 'saludo' => 'Hello', 'lugar' => 'Estados Unidos', 'foto' => 'images/portada/idiomas/ingles.webp', 'ciclos' => [10, 10, 6]],
        ['nombre' => 'Francés', 'saludo' => 'Bonjour', 'lugar' => 'Francia', 'foto' => 'images/portada/idiomas/frances.webp', 'ciclos' => [6, 6, 6]],
        ['nombre' => 'Italiano', 'saludo' => 'Ciao', 'lugar' => 'Italia', 'foto' => 'images/portada/idiomas/italiano.webp', 'ciclos' => [4, 4, 4]],
        ['nombre' => 'Portugués', 'saludo' => 'Olá', 'lugar' => 'Brasil', 'foto' => 'images/portada/idiomas/portugues.webp', 'ciclos' => [6, 6, 6]],
        ['nombre' => 'Quechua ancashino', 'saludo' => 'Nuestra lengua está viva', 'lugar' => 'Áncash, Perú', 'foto' => 'images/portada/idiomas/quechua.webp', 'ciclos' => [6, 6, 6]],
        ['nombre' => 'Alemán', 'saludo' => 'Hallo', 'lugar' => 'Alemania', 'foto' => 'images/portada/idiomas/aleman.webp', 'ciclos' => [6, 6, 6]],
        ['nombre' => 'Japonés', 'saludo' => 'Konnichiwa', 'lugar' => 'Japón', 'foto' => 'images/portada/idiomas/japones.webp', 'ciclos' => null],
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

    /** @var list<Programa> */
    public const array PROGRAMAS = [
        ['nombre' => 'Inglés básico, ciclo regular', 'para' => 'Una hora y media por día, de lunes a viernes.', 'inicio' => '2027-01-04', 'dias' => 'Lunes a viernes', 'horario' => '8:00 a 9:30 a. m. o 6:30 a 8:00 p. m.', 'duracion' => '10 meses', 'modalidad' => 'Presencial', 'matricula' => '20.00', 'pension' => '100.00'],
        ['nombre' => 'Inglés básico, ciclo acelerado', 'para' => 'El nivel básico en la mitad del tiempo, los fines de semana.', 'inicio' => '2027-01-09', 'dias' => 'Sábados y domingos', 'horario' => '8:00 a. m. a 3:30 p. m.', 'duracion' => '5 meses', 'modalidad' => 'Presencial', 'matricula' => '20.00', 'pension' => '200.00'],
        ['nombre' => 'Idiomas para posgrado', 'para' => 'Inglés e italiano para el requisito de idioma de maestrías y doctorados.', 'inicio' => null, 'dias' => 'Lunes a viernes; inglés intermedio, sábados y domingos', 'horario' => '7:00 a 10:00 p. m., de lunes a viernes', 'duracion' => '3 meses', 'modalidad' => 'Virtual, con clases en vivo', 'matricula' => '50.00', 'pension' => '240.00'],
    ];

    public const string LUGAR_DE_PAGO = 'Pague en la Tesorería del local central de la UNASAM: Av. Centenario N.° 200, Independencia, Huaraz.';

    public const string NOTA_DE_PROGRAMAS = 'Para el ciclo acelerado, presente en la oficina del centro su recibo y una copia de su DNI con su número de WhatsApp. Nota mínima aprobatoria: 15.';

    public const string WHATSAPP = '903317433';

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

    /** @var list<TramiteExplicado> */
    public const array TRAMITES = [
        ['grupo' => 'Constancias y certificados', 'nombre' => 'Constancia de notas', 'para' => 'Paso 1. Acredita las notas de los ciclos aprobados de un nivel.', 'requisitos' => ['FUT', 'Copia simple del DNI, legible', 'Recibo de pago'], 'costo' => 'S/ 20.00 por nivel', 'aviso' => null],
        ['grupo' => 'Constancias y certificados', 'nombre' => 'Certificado de estudios', 'para' => 'Paso 2. Acredita la culminación de un nivel; se solicita con la constancia de notas ya emitida.', 'requisitos' => ['FUT', 'Copia de la constancia de notas del nivel', 'Copia simple del DNI, legible', '2 fotografías tamaño carné por nivel, con terno y fondo blanco', 'Recibo de pago'], 'costo' => 'Básico S/ 50.00 · Intermedio S/ 60.00 · Avanzado S/ 70.00', 'aviso' => null],
        ['grupo' => 'Posgrado', 'nombre' => 'Acreditación para posgrado', 'para' => 'Paso 1. Para los grados de maestría y doctorado.', 'requisitos' => ['FUT, indicando la mención del grado de maestría o doctorado', 'Copia simple del DNI, legible', 'Recibo de pago'], 'costo' => 'S/ 50.00 por nivel', 'aviso' => null],
        ['grupo' => 'Posgrado', 'nombre' => 'Certificado de estudios para posgrado', 'para' => 'Paso 2. Se solicita con la acreditación ya emitida.', 'requisitos' => ['FUT', 'Copia de la acreditación', 'Copia simple del DNI, legible', '2 fotografías tamaño carné por nivel, a color, con terno y fondo blanco', 'Recibo de pago'], 'costo' => 'Básico S/ 100.00 · Intermedio S/ 110.00 · Avanzado S/ 120.00', 'aviso' => null],
        ['grupo' => 'Exámenes', 'nombre' => 'Examen de clasificación', 'para' => 'Para alumnos nuevos que ya conocen el idioma.', 'requisitos' => ['FUT', 'Recibo de pago', 'Copia de DNI'], 'costo' => 'S/ 40.00', 'aviso' => null],
        ['grupo' => 'Exámenes', 'nombre' => 'Examen de reclasificación', 'para' => 'Para alumnos del centro que dejaron de estudiar dos meses o más.', 'requisitos' => ['FUT', 'Recibo de pago', 'Copia de DNI'], 'costo' => 'S/ 40.00', 'aviso' => null],
        ['grupo' => 'Exámenes', 'nombre' => 'Examen de suficiencia, pregrado', 'para' => 'Para demostrar el dominio de un nivel sin cursarlo.', 'requisitos' => ['FUT', 'Recibo de pago', 'Copia de DNI'], 'costo' => 'S/ 200.00 por nivel', 'aviso' => self::AVISO_DE_SUFICIENCIA],
        ['grupo' => 'Exámenes', 'nombre' => 'Examen de suficiencia, posgrado', 'para' => 'Para demostrar el dominio de un nivel exigido en maestrías y doctorados.', 'requisitos' => ['FUT', 'Recibo de pago', 'Copia de DNI'], 'costo' => 'S/ 320.00 por nivel', 'aviso' => self::AVISO_DE_SUFICIENCIA],
        ['grupo' => 'Otros', 'nombre' => 'Media beca', 'para' => 'Se solicita con el FUT. La oficina del centro informa sobre las modalidades.', 'requisitos' => ['FUT, indicando la modalidad de la beca'], 'costo' => 'Informes en la oficina', 'aviso' => null],
    ];

    /** @var list<array{etiqueta: string, url: string}> */
    public const array REDES = [
        ['etiqueta' => 'Facebook', 'url' => 'https://www.facebook.com/Cidunasam'],
        ['etiqueta' => 'Instagram', 'url' => 'https://www.instagram.com/centro_de_idiomas_unasam'],
        ['etiqueta' => 'TikTok', 'url' => 'https://www.tiktok.com/@cid.unasam'],
    ];
}
