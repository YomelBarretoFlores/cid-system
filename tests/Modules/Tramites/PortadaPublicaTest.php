<?php

declare(strict_types=1);

use App\Modules\Academico\Enums\EstadoGrupo;
use App\Modules\Academico\Enums\EstadoPeriodo;
use App\Modules\Academico\Models\Aula;
use App\Modules\Academico\Models\Ciclo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Horario;
use App\Modules\Academico\Models\Idioma;
use App\Modules\Academico\Models\Periodo;
use App\Modules\Matricula\Data\VigenciaDeClasificacion;
use App\Modules\Pagos\Enums\TipoConcepto;
use App\Modules\Pagos\Models\Concepto;
use App\Modules\Pagos\Models\FuenteDeConcepto;
use App\Modules\Pagos\Models\Tarifa;
use App\Modules\Personas\Models\Persona;
use App\Modules\Tramites\Support\InformacionDelCentro;
use App\Shared\Ui\RecursoPublico;
use Carbon\CarbonImmutable;
use Tests\Support\PortalDocente;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-10-24 10:30', 'America/Lima'));
    $matricula = Concepto::factory()->create(['codigo' => 'TUSNE-012', 'nombre' => 'Matrícula por ciclo', 'fuente_id' => FuenteDeConcepto::idDe('tusne')]);
    Tarifa::factory()->for($matricula)->create(['tipo_vinculo' => 'estudiante_unasam', 'monto' => '120.00', 'vigente_desde' => '2026-03-01']);
    Tarifa::factory()->for($matricula)->create(['tipo_vinculo' => 'publico_general', 'monto' => '180.00', 'vigente_desde' => '2026-03-01']);
});

function periodoDePortada(): Periodo
{
    return Periodo::factory()->create([
        'nombre' => '2026-II', 'estado' => EstadoPeriodo::MatriculaAbierta,
        'matricula_inicio' => '2026-10-06', 'matricula_fin' => '2026-10-31', 'fecha_inicio' => '2026-11-03', 'fecha_fin' => '2026-12-20',
    ]);
}

it('publishes the open period with its groups, fees, dates and entries, without private group data', function (): void {
    $ingles = Idioma::factory()->create(['nombre' => 'Inglés']);
    $grupo = Grupo::factory()->for(periodoDePortada())->for(Ciclo::factory()->for($ingles)->state(['numero' => 1]))->create([
        'estado' => EstadoGrupo::Abierto, 'modalidad' => 'virtual', 'cupo_maximo' => 20, 'matriculados' => 18,
        'aula_id' => Aula::factory()->create(['codigo' => 'AULA-SECRETA'])->id, 'enlace_virtual' => 'https://meet.example.test/privado',
    ]);
    Horario::factory()->for($grupo)->create(['dia_semana' => 2, 'hora_inicio' => '19:00', 'hora_fin' => '21:15']);
    [, $docente] = PortalDocente::docente();
    Persona::query()->whereKey($docente->persona_id)->update(['nombres' => 'DocenteReservado']);
    PortalDocente::asignar($grupo, $docente);

    $this->get('/')
        ->assertOk()
        ->assertSeeText('Matrícula 2026-II abierta hasta el 31 de octubre')
        ->assertSeeText('Oferta 2026-II')
        ->assertSeeTextInOrder(['Ciclo', 'Nivel', 'Días', 'Hora', 'Modalidad', 'Inicio', 'Vacantes', 'Ciclo I', 'Mar', '19:00–21:15', 'Virtual', '3 nov', '2 vacantes'])
        ->assertSeeText('Vacantes al 24 oct, 10:30')
        ->assertSeeText('TUSNE-012 · TUSNE')
        ->assertSeeText('S/ 120.00')
        ->assertSeeText('S/ 180.00')
        ->assertSeeText('Tarifas vigentes desde el 1 de marzo de 2026.')
        ->assertSeeTextInOrder(['En curso', '6 – 31 oct', 'Próximo', '3 nov', 'Próximo', '20 dic'])
        ->assertSee(route('ingresar'), false)
        ->assertSee(route('estudiante.registro'), false)
        ->assertSee(route('verificacion.documento'), false)
        ->assertDontSee('AULA-SECRETA')
        ->assertDontSee('meet.example.test')
        ->assertDontSee('DocenteReservado')
        ->assertDontSee('noindex')
        ->assertDontSee('laravel.com');
});

it('marks a full group and a group not yet open for enrollment', function (): void {
    $ciclo = Ciclo::factory()->for(Idioma::factory()->create(['nombre' => 'Quechua']))->create(['numero' => 2]);
    $periodo = periodoDePortada();
    Grupo::factory()->for($periodo)->for($ciclo)->create(['estado' => EstadoGrupo::Abierto, 'cupo_maximo' => 20, 'matriculados' => 20]);
    Grupo::factory()->for($periodo)->for($ciclo)->create(['estado' => EstadoGrupo::Programado]);

    $this->get('/')->assertOk()->assertSeeText('Sin vacantes')->assertSeeText('Matrícula por abrir')->assertDontSeeText('Próximamente')->assertSeeText('Ciclo II');
});

it('still shows the fees and requirements when no period is open or planned', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSeeText('Listado oficial de cursos de diciembre de 2026.')
        ->assertSeeText('S/ 120.00')
        ->assertSeeText('Cree su cuenta')
        ->assertDontSeeText('Fechas del periodo');
});

it('dates each step of the period by the day in Lima, including its last day', function (string $momento, array $esperado): void {
    $this->travelTo(CarbonImmutable::parse($momento, 'America/Lima'));
    periodoDePortada()->update(['matricula_inicio' => '2026-10-20', 'matricula_fin' => '2026-11-03', 'fecha_inicio' => '2026-11-03']);

    $this->get('/')->assertOk()->assertSeeTextInOrder($esperado);
})->with([
    'before the period, late evening' => ['2026-10-19 23:30', ['Próximo', '20 oct – 3 nov', 'Próximo', '3 nov']],
    'last enrollment day, which is also the first day of classes, late evening' => ['2026-11-03 23:30', ['En curso', '20 oct – 3 nov', 'Hoy', '3 nov', 'Próximo', '20 dic']],
]);

it('shows only the fees in force on the Lima day, late in the evening', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-10-31 23:30', 'America/Lima'));
    $examen = Concepto::factory()->create(['codigo' => 'TUSNE-015', 'nombre' => 'Examen de clasificación']);
    Tarifa::factory()->for($examen)->create(['tipo_vinculo' => 'publico_general', 'monto' => '55.00', 'vigente_desde' => '2026-01-01', 'vigente_hasta' => '2026-10-31']);
    Tarifa::factory()->for($examen)->create(['tipo_vinculo' => 'publico_general', 'monto' => '65.00', 'vigente_desde' => '2026-11-01']);

    $this->get('/')->assertOk()->assertSeeText('S/ 55.00')->assertDontSeeText('S/ 65.00');
});

it('escapes catalog names, also inside the data of the client filters', function (): void {
    $periodo = periodoDePortada();
    $periodo->update(['nombre' => '<img src=x onerror=alert(3)>']);
    $idioma = Idioma::factory()->create(['nombre' => '<script>alert(1)</script>"\'x']);
    Grupo::factory()->for($periodo)->for(Ciclo::factory()->for($idioma)->state(['numero' => 1]))->create(['estado' => EstadoGrupo::Abierto]);
    Concepto::factory()->create(['nombre' => '<script>alert(2)</script>'])->tarifas()->create(['tipo_vinculo' => 'publico_general', 'monto' => '10.00', 'vigente_desde' => '2026-01-01']);

    expect($this->get('/')->assertOk()->getContent())
        ->not->toContain('<script>alert(1)')
        ->not->toContain('<script>alert(2)')
        ->not->toContain('<img src=x');
});

it('gives staff a header link to the panel sign-in and names the centre in the headline', function (): void {
    periodoDePortada();

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['<header', 'Personal CILN', '</header>'], false)
        ->assertSee('href="'.route('filament.admin.auth.login').'"', false)
        ->assertSeeInOrder(['<h1', 'Centro de Idiomas y Lenguas Nativas', '</h1>'], false);
});

it('shows each catalog language with the drawing of its flag', function (): void {
    Idioma::factory()->create(['nombre' => 'Inglés']);
    Idioma::factory()->create(['nombre' => 'Quechua']);

    $html = $this->get('/')->assertOk()->getContent();
    $flagDe = function (string $idioma) use ($html): string {
        preg_match('/<li data-idioma="'.preg_quote($idioma, '/').'".*?<\/li>/s', $html, $fila);
        expect($fila)->not->toBeEmpty();

        return $fila[0];
    };

    expect($flagDe('Inglés'))->toContain('#3C3B6E')->toContain('#B22234')->toContain('#FFFFFF')
        ->and($flagDe('Quechua'))->toContain('#E30613')->toContain('#6F2C91');
});

it('links to the dates section from the header and footer only when the home shows it', function (): void {
    $this->get('/')->assertOk()->assertDontSee(route('portada').'#fechas', false);
    $this->get(route('verificacion.documento'))->assertOk()->assertDontSee(route('portada').'#fechas', false);

    periodoDePortada();

    $this->get('/')->assertOk()->assertSee('href="'.route('portada').'#fechas"', false);
});

it('states the placement exam fee of each link and how long the request stays valid', function (): void {
    $examen = Concepto::factory()->create(['codigo' => 'TUSNE-015', 'nombre' => 'Examen de clasificación', 'tipo' => TipoConcepto::ExamenClasificacion]);
    Tarifa::factory()->for($examen)->create(['tipo_vinculo' => 'estudiante_unasam', 'monto' => '40.00', 'vigente_desde' => '2026-03-01']);
    Tarifa::factory()->for($examen)->create(['tipo_vinculo' => 'publico_general', 'monto' => '60.00', 'vigente_desde' => '2026-03-01']);

    $this->get('/')
        ->assertOk()
        ->assertSeeTextInOrder([
            '¿Ya conoce el idioma?',
            'Estudiante UNASAM', 'S/ 40.00', 'Público general', 'S/ 60.00',
            'vigente por '.VigenciaDeClasificacion::DIAS.' días',
            'Costos según su vínculo',
        ]);
});

it('keeps the placement exam steps but omits the fee when no placement exam fee is in force', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSeeText('¿Ya conoce el idioma?')
        ->assertSeeText('vigente por '.VigenciaDeClasificacion::DIAS.' días')
        ->assertDontSeeText('Costo del examen');
});

it('sums up the period in a band of figures under the headline', function (): void {
    $periodo = periodoDePortada();
    $ingles = Idioma::factory()->create(['nombre' => 'Inglés']);
    $quechua = Idioma::factory()->create(['nombre' => 'Quechua']);
    $cicloI = Ciclo::factory()->for($ingles)->create(['numero' => 1]);
    Ciclo::factory()->for($ingles)->create(['numero' => 2]);
    Ciclo::factory()->for($ingles)->create(['numero' => 3]);
    Ciclo::factory()->for($quechua)->create(['numero' => 1]);
    Grupo::factory()->for($periodo)->for($cicloI)->create(['estado' => EstadoGrupo::Abierto, 'cupo_maximo' => 20, 'matriculados' => 5]);
    Grupo::factory()->for($periodo)->for($cicloI)->create(['estado' => EstadoGrupo::Abierto, 'cupo_maximo' => 20, 'matriculados' => 20]);

    preg_match('/<dl[^>]*aria-label="Cifras del periodo"[^>]*>.*?<\/dl>/s', $this->get('/')->assertOk()->getContent(), $banda);

    expect(preg_replace('/\s+/', ' ', trim(strip_tags($banda[0] ?? ''))))
        ->toBe('Idiomas 7 Grupos con vacantes 1 Ciclos por idioma 3 Inicio de clases 3 nov');
});

it('sums up the official course list, with classes starting every month, while no group is published', function (): void {
    Ciclo::factory()->for(Idioma::factory()->create(['nombre' => 'Inglés']))->create(['numero' => 1]);

    preg_match('/<dl[^>]*aria-label="Cifras del periodo"[^>]*>.*?<\/dl>/s', $this->get('/')->assertOk()->assertDontSeeText('Por anunciar')->getContent(), $banda);

    expect(preg_replace('/\s+/', ' ', trim(strip_tags($banda[0] ?? ''))))
        ->toBe('Idiomas 7 Grupos en diciembre de 2026 23 Niveles: básico, intermedio y avanzado 3 Inicio de clases Cada mes');
});

it('describes each language with its cycles, teaching hours, modalities with groups and the lowest enrollment fee', function (): void {
    $ingles = Idioma::factory()->create(['nombre' => 'Inglés']);
    $cicloI = Ciclo::factory()->for($ingles)->create(['numero' => 1, 'horas_lectivas' => 60]);
    Ciclo::factory()->for($ingles)->create(['numero' => 2, 'horas_lectivas' => 64]);
    Grupo::factory()->for(periodoDePortada())->for($cicloI)->create(['estado' => EstadoGrupo::Abierto, 'modalidad' => 'virtual']);
    Ciclo::factory()->for(Idioma::factory()->create(['nombre' => 'Quechua']))->create(['numero' => 1, 'horas_lectivas' => 48]);

    $html = $this->get('/')->assertOk()->getContent();
    $ficha = fn (string $idioma): string => preg_replace('/\s+/', ' ', strip_tags(preg_match('/<li data-idioma="'.preg_quote($idioma, '/').'".*?<\/li>/s', $html, $fila) ? $fila[0] : ''));

    expect($ficha('Inglés'))->toContain('Ciclos 2 (I a II)')->toContain('Horas lectivas por ciclo 60 a 64')
        ->toContain('Modalidades Virtual')->toContain('Matrícula desde S/ 120.00')
        ->and($ficha('Quechua'))->toContain('Ciclos 1 (I)')->toContain('Horas lectivas por ciclo 48')
        ->toContain('Modalidades Sin grupos en este periodo')->toContain('Matrícula desde S/ 120.00');
});

it('names only the modalities of the published groups and drops the modality filter when there is one', function (): void {
    $ciclo = Ciclo::factory()->for(Idioma::factory()->create(['nombre' => 'Inglés']))->create(['numero' => 1]);
    Grupo::factory()->for(periodoDePortada())->for($ciclo)->create(['estado' => EstadoGrupo::Abierto, 'modalidad' => 'presencial']);

    $this->get('/')
        ->assertOk()
        ->assertSeeText('Modalidad: Presencial.')
        ->assertSeeText('Modalidad de dictado')
        ->assertDontSeeText('Virtual')
        ->assertDontSeeText('Semipresencial')
        ->assertDontSee('aria-label="Modalidad"', false);
});

it('adds a modality and the modality filter as soon as a group of it is published', function (): void {
    $ciclo = Ciclo::factory()->for(Idioma::factory()->create(['nombre' => 'Inglés']))->create(['numero' => 1]);
    $periodo = periodoDePortada();
    Grupo::factory()->for($periodo)->for($ciclo)->create(['estado' => EstadoGrupo::Abierto, 'modalidad' => 'presencial']);
    Grupo::factory()->for($periodo)->for($ciclo)->create(['estado' => EstadoGrupo::Abierto, 'modalidad' => 'virtual']);

    $this->get('/')
        ->assertOk()
        ->assertSeeText('Modalidades: Presencial y Virtual.')
        ->assertSeeText('Modalidades de dictado')
        ->assertSee('aria-label="Modalidad"', false)
        ->assertDontSeeText('Semipresencial');
});

it('presents the modalities of the official course list when no group is published yet', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSeeText('Modalidades: Presencial y Virtual.')
        ->assertDontSeeText('Semipresencial');
});

it('names the seven languages, their schedules and fees from the official lists while the catalogs are empty, with nothing announced as coming soon', function (): void {
    DB::table('pag_tarifas')->delete();

    $this->get('/')
        ->assertOk()
        ->assertSeeTextInOrder(['Inglés', 'Francés', 'Italiano', 'Portugués', 'Quechua ancashino', 'Alemán', 'Japonés'])
        ->assertSeeText('Básico: 10 ciclos · Intermedio: 10 ciclos · Avanzado: 6 ciclos.')
        ->assertSeeTextInOrder(['Listado oficial de cursos de diciembre de 2026.', 'Básico I', '8:00 a. m. – 9:30 a. m.', 'Presencial'])
        ->assertSeeTextInOrder(['Matrícula', 'S/ 20.00', 'Pensión mensual, ciclo regular', 'S/ 100.00', 'Pensión mensual, ciclo acelerado', 'S/ 200.00'])
        ->assertSeeTextInOrder(['Suficiencia de pregrado, por nivel', 'S/ 200.00', 'Suficiencia de posgrado, por nivel', 'S/ 320.00'])
        ->assertDontSeeText('pronto')
        ->assertDontSeeText('Próximamente');
});

it('keeps the seven official languages when the center has registered only some, without repeating one or showing a retired one', function (): void {
    Idioma::factory()->create(['nombre' => 'Inglés británico']);
    Idioma::factory()->create(['nombre' => 'Quechua']);
    Idioma::factory()->create(['nombre' => 'Japonés', 'activo' => false]);

    preg_match_all('/data-idioma="([^"]+)"/', $this->get('/')->assertOk()->getContent(), $idiomas);

    expect($idiomas[1])->toEqualCanonicalizing(['Inglés británico', 'Quechua', 'Francés', 'Italiano', 'Portugués', 'Alemán']);
});

it('shows every official language with its greeting and a picture that exists', function (): void {
    $portada = $this->get('/')->assertOk()->assertSeeText('Bonjour')->assertSeeText('Konnichiwa');

    foreach (InformacionDelCentro::IDIOMAS as ['foto' => $foto]) {
        $portada->assertSee(RecursoPublico::url($foto), false);
        expect(public_path($foto))->toBeFile();
    }
});

it('places each taught language on the globe, starting from Huaraz, and leaves out one without a known place', function (): void {
    Idioma::factory()->create(['nombre' => 'Ruso']);
    Idioma::factory()->create(['nombre' => 'Japonés', 'activo' => false]);

    preg_match('/aria-label="Ver el idioma en el globo".*?<\/div>/s', $this->get('/')->assertOk()->getContent(), $botones);
    preg_match_all('/<button.*?<\/button>/s', $botones[0] ?? '', $idiomas);
    $nombres = array_map(fn (string $boton): string => trim(strip_tags($boton)), $idiomas[0]);

    expect($nombres)->toEqualCanonicalizing(['Inglés', 'Francés', 'Italiano', 'Portugués', 'Quechua ancashino', 'Alemán'])
        ->and(implode('', preg_grep('/aria-pressed="true"/', $idiomas[0]) ?: []))->toContain('Quechua ancashino');
});

it('offers the request form to download, with the requirements and cost of each procedure, and the news of the center', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:00', 'America/Lima'));
    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.RecursoPublico::url('documentos/fut-centro-de-idiomas.pdf').'"', false)
        ->assertSeeTextInOrder(['Trámites y formularios', 'Certificado de estudios', 'Avanzado S/ 70.00', '2 fotografías tamaño carné por nivel'])
        ->assertSeeTextInOrder(['Noticias y comunicados', 'Matrícula del ciclo de diciembre en siete idiomas'])
        ->assertSee('href="https://www.facebook.com/Cidunasam"', false);

    expect(file_get_contents(public_path('documentos/fut-centro-de-idiomas.pdf'), length: 5))->toBe('%PDF-');
});

it('announces the summer program under its own address, with its nine flyers to open in full size', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-29 10:00', 'America/Lima'));
    preg_match('/<article id="vacaciones-utiles".*?<\/article>/s', $this->get('/')->assertOk()->getContent(), $articulo);
    preg_match_all('/<a href="([^"]+\.webp[^"]*)"[^>]*>\s*<img src="([^"]+)" alt="([^"]+)"/', $articulo[0] ?? '', $afiches);

    expect(strip_tags($articulo[0] ?? ''))->toContain('Vacaciones Útiles 2026', 'niñas y niños')
        ->and($articulo[0] ?? '')->toContain('href="https://wa.me/51903317433"')
        ->and($afiches[3])->toHaveCount(9)->each->toStartWith('Vacaciones Útiles 2026');

    foreach ([...$afiches[1], ...$afiches[2]] as $url) {
        expect(public_path(ltrim((string) parse_url($url, PHP_URL_PATH), '/')))->toBeFile();
    }
});

it('announces the start date of each program only until that day, with the cost of the first month', function (string $hoy, bool $anunciado): void {
    $this->travelTo(CarbonImmutable::parse($hoy, 'America/Lima'));
    DB::table('pag_tarifas')->delete();

    preg_match('/<section id="programas".*?<\/section>/s', $this->get('/')->assertOk()->getContent(), $seccion);
    $programas = preg_replace('/\s+/', ' ', strip_tags($seccion[0] ?? ''));

    expect($programas)->toMatch('/Inglés básico, ciclo regular .*S\/ 120\.00.* Inglés básico, ciclo acelerado .*S\/ 220\.00.* Idiomas para posgrado .*S\/ 290\.00/u')
        ->and(str_contains((string) $programas, 'Lunes 4 de enero'))->toBe($anunciado)
        ->and(str_contains((string) $programas, 'Sábado 9 de enero'))->toBe($anunciado)
        ->and(str_contains((string) $programas, 'Todos los meses'))->toBe(! $anunciado);
})->with([
    'before the start' => ['2026-12-22 10:00', true],
    'after the start' => ['2027-01-10 00:30', false],
]);

it('leaves the published programs out once the center registers its own fees', function (): void {
    $this->get('/')->assertOk()->assertDontSeeText('Inglés básico, ciclo acelerado')->assertDontSee('#programas', false);
});

it('starts with direct links to what visitors come for', function (): void {
    preg_match('/<nav[^>]*aria-label="Accesos rápidos".*?<\/nav>/s', $this->get('/')->assertOk()->getContent(), $accesos);

    expect($accesos[0] ?? '')
        ->toContain('href="#requisitos"')->toContain('href="#oferta"')->toContain('href="#costos"')->toContain('href="#tramites"')
        ->toContain('href="'.RecursoPublico::url('documentos/fut-centro-de-idiomas.pdf').'"')
        ->toContain('href="'.route('verificacion.documento').'"');
});
