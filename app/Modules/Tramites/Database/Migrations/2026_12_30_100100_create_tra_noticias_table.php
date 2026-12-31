<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const string CARPETA = 'images/noticias/vacaciones-utiles-2026';

    private const array AFICHES = [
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

    public function up(): void
    {
        Schema::create('tra_noticias', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 80)->unique();
            $table->string('titulo', 150);
            $table->text('detalle');
            $table->date('publicar_desde');
            $table->date('publicar_hasta')->nullable();
            $table->boolean('activa')->default(true);
            $table->jsonb('afiches')->default('[]');
            $table->string('destino', 20)->nullable();
            $table->string('enlace', 255)->nullable();
            $table->string('accion', 60)->nullable();
            $table->timestampsTz();
            $table->index(['activa', 'publicar_desde']);
        });

        DB::statement("ALTER TABLE tra_noticias ADD CONSTRAINT tra_noticias_codigo_check CHECK (codigo ~ '^[a-z0-9]+(-[a-z0-9]+)*$')");
        DB::statement("ALTER TABLE tra_noticias ADD CONSTRAINT tra_noticias_textos_check CHECK (btrim(titulo) <> '' AND btrim(detalle) <> '')");
        DB::statement('ALTER TABLE tra_noticias ADD CONSTRAINT tra_noticias_fechas_check CHECK (publicar_hasta >= publicar_desde)');
        DB::statement("ALTER TABLE tra_noticias ADD CONSTRAINT tra_noticias_afiches_check CHECK (jsonb_typeof(afiches) = 'array')");
        DB::statement("ALTER TABLE tra_noticias ADD CONSTRAINT tra_noticias_destino_check CHECK (destino IN ('whatsapp', 'horarios', 'ingresar', 'enlace'))");
        DB::statement("ALTER TABLE tra_noticias ADD CONSTRAINT tra_noticias_enlace_check CHECK ((destino IS NOT DISTINCT FROM 'enlace') = (enlace IS NOT NULL) AND (enlace IS NULL OR enlace LIKE 'https://%'))");
        DB::statement('ALTER TABLE tra_noticias ADD CONSTRAINT tra_noticias_accion_check CHECK ((destino IS NULL) = (accion IS NULL))');
        DB::statement('CREATE TRIGGER tra_noticias_auditoria AFTER INSERT OR UPDATE OR DELETE ON tra_noticias FOR EACH ROW EXECUTE FUNCTION aud_registrar()');

        $this->insertar();

        DB::unprepared(<<<'SQL'
            COMMENT ON TABLE tra_noticias IS 'Noticias y comunicados de la portada pública, con sus afiches.';
            COMMENT ON COLUMN tra_noticias.id IS 'Identificador interno.';
            COMMENT ON COLUMN tra_noticias.codigo IS 'Dirección de la noticia dentro de la portada (#codigo); se genera del título y no cambia, para que los enlaces compartidos sigan sirviendo.';
            COMMENT ON COLUMN tra_noticias.titulo IS 'Título de la noticia.';
            COMMENT ON COLUMN tra_noticias.detalle IS 'Texto de la noticia.';
            COMMENT ON COLUMN tra_noticias.publicar_desde IS 'Fecha de la noticia y primer día en que se muestra (hora de Lima).';
            COMMENT ON COLUMN tra_noticias.publicar_hasta IS 'Último día en que se muestra; vacío si no vence.';
            COMMENT ON COLUMN tra_noticias.activa IS 'Indica si se muestra; una noticia se retira ocultándola.';
            COMMENT ON COLUMN tra_noticias.afiches IS 'Imágenes en orden: lista de {archivo, miniatura, ancho, alto, descripcion}; la primera se muestra grande.';
            COMMENT ON COLUMN tra_noticias.destino IS 'A dónde lleva su botón: whatsapp, horarios, ingresar o enlace; vacío si no tiene botón.';
            COMMENT ON COLUMN tra_noticias.enlace IS 'Dirección https del botón cuando el destino es enlace.';
            COMMENT ON COLUMN tra_noticias.accion IS 'Texto del botón.';
            COMMENT ON COLUMN tra_noticias.created_at IS 'Fecha y hora de registro.';
            COMMENT ON COLUMN tra_noticias.updated_at IS 'Fecha y hora de la última modificación.';
            SQL);
    }

    public function down(): void
    {
        Schema::drop('tra_noticias');
    }

    // The news the page printed before it was editable.
    private function insertar(): void
    {
        $noticias = [
            ['noticia-matricula-del-ciclo-de-diciembre', '2026-11-19', 'Matrícula del ciclo de diciembre en siete idiomas', 'Matrícula del 24 al 30 de noviembre: inglés, francés, italiano, portugués, quechua ancashino, alemán y japonés.', 'enlace', 'https://www.facebook.com/Cidunasam', 'Ver en Facebook'],
            ['noticia-inicio-de-clases-de-diciembre', '2026-11-24', 'Inicio de clases y listado de cursos de diciembre', 'Las clases del ciclo de diciembre empezaron el 24 de noviembre. El listado incluye grupos presenciales y virtuales.', 'horarios', null, 'Ver el listado de cursos'],
            ['noticia-nuevo-sistema-academico', '2026-12-02', 'Nuevo sistema académico del Centro de Idiomas', 'La matrícula, los pagos, las notas y los trámites se gestionan en línea. Se ingresa con el número de documento.', 'ingresar', null, 'Ingresar al sistema'],
            ['noticia-alianza-con-el-tecnologico-de-monterrey', '2026-12-14', 'La UNASAM establece una alianza con el Tecnológico de Monterrey', 'La alianza con la universidad mexicana busca impulsar la innovación educativa.', 'enlace', 'https://www.unasam.edu.pe', 'Noticias de la UNASAM'],
            ['noticia-ingles-basico-en-enero', '2026-12-22', 'Inglés básico: inicio de clases en enero', 'El ciclo regular empieza el lunes 4 de enero y el ciclo acelerado, el sábado 9 de enero. Ambos son presenciales.', 'whatsapp', null, 'Pedir informes por WhatsApp'],
            ['vacaciones-utiles', '2026-12-29', 'Vacaciones Útiles 2026', 'Idiomas para niñas y niños: inglés, francés, italiano, portugués, quechua ancashino, alemán y japonés. Cada afiche trae palabras y un juego para practicar en casa.', 'whatsapp', null, 'Informes y matrículas por WhatsApp'],
        ];
        $afiches = array_map(fn (string $archivo, string $tema): array => [
            'archivo' => self::CARPETA."/{$archivo}.webp", 'miniatura' => self::CARPETA."/{$archivo}-600.webp", 'ancho' => 600, 'alto' => 750, 'descripcion' => "Vacaciones Útiles 2026: {$tema}",
        ], array_keys(self::AFICHES), self::AFICHES);
        $ahora = now();

        DB::table('tra_noticias')->insert(array_map(fn (array $noticia): array => [
            ...array_combine(['codigo', 'publicar_desde', 'titulo', 'detalle', 'destino', 'enlace', 'accion'], $noticia),
            'afiches' => json_encode($noticia[0] === 'vacaciones-utiles' ? $afiches : [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'created_at' => $ahora, 'updated_at' => $ahora,
        ], $noticias));
    }
};
