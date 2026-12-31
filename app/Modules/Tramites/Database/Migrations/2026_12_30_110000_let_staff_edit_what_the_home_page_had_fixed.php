<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array COLUMNAS = ['programas', 'nota_programas', 'whatsapp', 'lugar_de_pago', 'tramites', 'fut', 'idiomas'];

    private const array REDES = [
        ['etiqueta' => 'Facebook', 'url' => 'https://www.facebook.com/Cidunasam'],
        ['etiqueta' => 'Instagram', 'url' => 'https://www.instagram.com/centro_de_idiomas_unasam'],
        ['etiqueta' => 'TikTok', 'url' => 'https://www.tiktok.com/@cid.unasam'],
    ];

    // An empty column keeps showing what the page already printed; only what staff change is stored.
    public function up(): void
    {
        Schema::table('tra_textos_portada', function (Blueprint $table): void {
            $table->jsonb('programas')->nullable();
            $table->string('nota_programas', 400)->nullable();
            $table->string('whatsapp', 9)->nullable();
            $table->string('lugar_de_pago', 250)->nullable();
            $table->jsonb('tramites')->nullable();
            $table->string('fut')->nullable();
            $table->jsonb('idiomas')->nullable();
        });

        DB::statement("ALTER TABLE tra_textos_portada ADD CONSTRAINT tra_textos_portada_centro_check CHECK (jsonb_typeof(programas) = 'array' AND jsonb_typeof(tramites) = 'array' AND jsonb_typeof(idiomas) = 'array')");
        DB::statement("ALTER TABLE tra_textos_portada ADD CONSTRAINT tra_textos_portada_whatsapp_check CHECK (whatsapp ~ '^9[0-9]{8}$')");

        // The news section had these links fixed; from now on they and the footer share one list. Rewriting the column runs no
        // UPDATE, so the audit trail records only staff edits.
        $redes = DB::getPdo()->quote((string) json_encode(self::REDES, JSON_UNESCAPED_SLASHES));
        DB::statement("ALTER TABLE tra_textos_portada ALTER COLUMN redes TYPE jsonb USING CASE WHEN redes = '[]'::jsonb THEN {$redes}::jsonb ELSE redes END");

        DB::unprepared(<<<'SQL'
            COMMENT ON COLUMN tra_textos_portada.redes IS 'Enlaces de la sección de noticias y del pie de página (redes sociales, web): lista de {etiqueta, url}, solo https, hasta 6.';
            COMMENT ON COLUMN tra_textos_portada.programas IS 'Programas que se anuncian: lista de {nombre, para, inicio, dias, horario, duracion, modalidad, matricula, pension}; vacía usa los publicados con el sistema.';
            COMMENT ON COLUMN tra_textos_portada.nota_programas IS 'Nota al pie de los programas; vacía usa la publicada con el sistema.';
            COMMENT ON COLUMN tra_textos_portada.whatsapp IS 'Celular de informes por WhatsApp, 9 dígitos sin código de país; vacío usa el publicado con el sistema.';
            COMMENT ON COLUMN tra_textos_portada.lugar_de_pago IS 'Indicación de dónde pagar, en costos y trámites; vacía usa la publicada con el sistema.';
            COMMENT ON COLUMN tra_textos_portada.tramites IS 'Trámites que se explican: lista de {grupo, nombre, para, requisitos, costo, aviso}; vacía usa los publicados con el sistema.';
            COMMENT ON COLUMN tra_textos_portada.fut IS 'Ruta en el disco público (portada/) del FUT en PDF subido; vacía usa el incluido en el sistema.';
            COMMENT ON COLUMN tra_textos_portada.idiomas IS 'Idiomas que se anuncian: lista de {nombre, saludo, lugar, foto, ciclos}; vacía usa los publicados con el sistema.';
            SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE tra_textos_portada DROP CONSTRAINT IF EXISTS tra_textos_portada_centro_check');
        DB::statement('ALTER TABLE tra_textos_portada DROP CONSTRAINT IF EXISTS tra_textos_portada_whatsapp_check');
        Schema::table('tra_textos_portada', fn (Blueprint $table) => $table->dropColumn(self::COLUMNAS));
    }
};
