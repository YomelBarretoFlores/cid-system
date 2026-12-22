<?php

declare(strict_types=1);

namespace App\Modules\Tramites\Support;

// What the CILN has officially published (course list of December 2026, fee and requirement posters). The home shows
// the languages, schedules and fees below only while the catalogs of the system are empty.
final class InformacionDelCentro
{
    public const string MES = 'diciembre de 2026';

    public const string FUT = 'documentos/fut-centro-de-idiomas.pdf';

    /** @var list<array{nombre: string, ciclos: array{int, int, int}|null}> cycles of the basic, intermediate and advanced levels */
    public const array IDIOMAS = [
        ['nombre' => 'Inglés', 'ciclos' => [10, 10, 6]],
        ['nombre' => 'Francés', 'ciclos' => [6, 6, 6]],
        ['nombre' => 'Italiano', 'ciclos' => [4, 4, 4]],
        ['nombre' => 'Portugués', 'ciclos' => [6, 6, 6]],
        ['nombre' => 'Quechua ancashino', 'ciclos' => [6, 6, 6]],
        ['nombre' => 'Alemán', 'ciclos' => [6, 6, 6]],
        ['nombre' => 'Japonés', 'ciclos' => null],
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
            ['Avanzado II', '8:00 p. m. – 9:30 p. m.', 'Virtual'],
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

    /** @var array<string, list<array{string, string}>> */
    public const array COSTOS = [
        'Estudios' => [
            ['Matrícula', 'S/ 10.00'],
            ['Pensión mensual', 'S/ 100.00'],
            ['Matrícula extemporánea', '20 % de recargo'],
        ],
        'Exámenes' => [
            ['Clasificación o reclasificación', 'S/ 40.00'],
            ['Suficiencia', 'S/ 180.00'],
        ],
        'Constancias y certificados' => [
            ['Constancia de notas, por nivel', 'S/ 20.00'],
            ['Certificado, nivel básico', 'S/ 50.00'],
            ['Certificado, nivel intermedio', 'S/ 60.00'],
            ['Certificado, nivel avanzado', 'S/ 70.00'],
        ],
        'Posgrado' => [
            ['Acreditación, por nivel', 'S/ 50.00'],
            ['Certificado, nivel básico', 'S/ 100.00'],
            ['Certificado, nivel intermedio', 'S/ 110.00'],
            ['Certificado, nivel avanzado', 'S/ 120.00'],
        ],
    ];

    /** @var list<array{nombre: string, para: string, requisitos: list<string>, costo: string}> */
    public const array TRAMITES = [
        ['nombre' => 'Constancia de notas', 'para' => 'Acredita las notas de los ciclos aprobados de un nivel.', 'requisitos' => ['FUT', 'Copia simple del DNI, legible', 'Recibo de pago'], 'costo' => 'S/ 20.00 por nivel'],
        ['nombre' => 'Certificado de estudios', 'para' => 'Acredita la culminación de un nivel. Se solicita con la constancia de notas ya emitida.', 'requisitos' => ['FUT', 'Constancia de notas del nivel', 'Copia simple del DNI, legible', '2 fotografías tamaño carné por nivel, con terno y fondo blanco', 'Recibo de pago'], 'costo' => 'Básico S/ 50.00 · Intermedio S/ 60.00 · Avanzado S/ 70.00'],
        ['nombre' => 'Acreditación para posgrado', 'para' => 'Para grados de maestría o doctorado.', 'requisitos' => ['FUT, indicando la mención del grado', 'Copia simple del DNI, legible', 'Recibo de pago'], 'costo' => 'S/ 50.00 por nivel'],
        ['nombre' => 'Certificado de estudios para posgrado', 'para' => 'Se solicita con la acreditación ya emitida.', 'requisitos' => ['FUT', 'Constancia de acreditación', 'Copia simple del DNI, legible', '2 fotografías tamaño carné por nivel, a color, con terno y fondo blanco', 'Recibo de pago'], 'costo' => 'Básico S/ 100.00 · Intermedio S/ 110.00 · Avanzado S/ 120.00'],
        ['nombre' => 'Examen de clasificación', 'para' => 'Para alumnos nuevos que ya conocen el idioma.', 'requisitos' => ['FUT', 'Recibo de pago'], 'costo' => 'S/ 40.00'],
        ['nombre' => 'Examen de reclasificación', 'para' => 'Para alumnos que dejaron de estudiar dos meses o más.', 'requisitos' => ['FUT', 'Recibo de pago'], 'costo' => 'S/ 40.00'],
        ['nombre' => 'Examen de suficiencia', 'para' => 'Para demostrar el dominio de un nivel sin cursarlo.', 'requisitos' => ['FUT', 'Recibo de pago'], 'costo' => 'S/ 180.00'],
    ];

    /** @var list<array{fecha: string, titulo: string, detalle: string, enlace: string, accion: string}> */
    public const array COMUNICADOS = [
        ['fecha' => '14 de diciembre de 2026', 'titulo' => 'La UNASAM establece una alianza con el Tecnológico de Monterrey', 'detalle' => 'La alianza con la universidad mexicana busca impulsar la innovación educativa.', 'enlace' => 'https://www.unasam.edu.pe', 'accion' => 'Noticias de la UNASAM'],
        ['fecha' => '2 de diciembre de 2026', 'titulo' => 'Nuevo sistema académico del Centro de Idiomas', 'detalle' => 'La matrícula, los pagos, las notas y los trámites se gestionan en línea. Se ingresa con el número de documento.', 'enlace' => '/ingresar', 'accion' => 'Ingresar al sistema'],
        ['fecha' => '24 de noviembre de 2026', 'titulo' => 'Inicio de clases y listado de cursos de diciembre', 'detalle' => 'Las clases del ciclo de diciembre empezaron el 24 de noviembre. El listado incluye grupos presenciales y virtuales.', 'enlace' => '#oferta', 'accion' => 'Ver el listado de cursos'],
        ['fecha' => '19 de noviembre de 2026', 'titulo' => 'Matrícula del ciclo de diciembre en siete idiomas', 'detalle' => 'Matrícula del 24 al 30 de noviembre: inglés, francés, italiano, portugués, quechua ancashino, alemán y japonés.', 'enlace' => 'https://www.facebook.com/Cidunasam', 'accion' => 'Ver en Facebook'],
    ];

    /** @var array<string, string> */
    public const array REDES = [
        'Facebook' => 'https://www.facebook.com/Cidunasam',
        'Instagram' => 'https://www.instagram.com/centro_de_idiomas_unasam',
        'TikTok' => 'https://www.tiktok.com/@cid.unasam',
    ];
}
