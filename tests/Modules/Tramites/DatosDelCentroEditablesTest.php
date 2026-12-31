<?php

declare(strict_types=1);

use App\Modules\Pagos\Models\Tarifa;
use App\Modules\Tramites\Actions\ConsultarTextosDePortada;
use App\Modules\Tramites\Actions\GuardarTextosDePortada;
use App\Modules\Tramites\Enums\PermisoTramite;
use App\Modules\Tramites\Filament\Pages\EditarContenidoDePortada;
use App\Modules\Tramites\Filament\Pages\Schemas\FormularioDeContenidoDePortada;
use App\Modules\Tramites\Models\TextosDePortada;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use App\Shared\Ui\RecursoPublico;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-30 10:30', 'America/Lima'));
    $this->encargado = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, PermisoTramite::Configurar->value]);
    Storage::fake('public');
});

/**
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function centroConCambios(array $cambios = []): array
{
    return [...FormularioDeContenidoDePortada::estado(app(ConsultarTextosDePortada::class)()), ...$cambios];
}

/**
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function filaDelCentro(string $lista, array $cambios = []): array
{
    return [...centroConCambios()[$lista][0], ...$cambios];
}

function pdfSintetico(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('fut.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
}

function seccionPublicada(string $id): string
{
    $desde = explode('<section id="'.$id.'"', test()->get('/')->assertOk()->getContent())[1] ?? '';

    return (string) preg_replace('/\s+/', ' ', strip_tags('<p'.explode('<section id=', $desde)[0]));
}

it('leaves the page as it was and stores nothing of the center when the form is saved untouched', function (): void {
    $antes = $this->get('/')->getContent();

    Livewire::actingAs($this->encargado)->test(EditarContenidoDePortada::class)->call('guardar')->assertHasNoFormErrors();
    auth()->logout();

    $sinClaves = fn (string $html): string => (string) preg_replace('/(wire:[a-z:]+|csrf-token" content|data-csrf|nonce)="[^"]*"/', '', $html);
    expect($sinClaves($this->get('/')->getContent()))->toBe($sinClaves($antes))
        ->and(TextosDePortada::query()->sole()->only(['programas', 'nota_programas', 'whatsapp', 'lugar_de_pago', 'tramites', 'fut', 'idiomas']))->each->toBeNull();
});

it('publishes the programs edited in the panel, adding up the first month', function (): void {
    Livewire::actingAs($this->encargado)->test(EditarContenidoDePortada::class)
        ->fillForm(['programas' => [filaDelCentro('programas', ['nombre' => 'Programa sintético', 'inicio' => '2027-02-01', 'matricula' => '25.5', 'pension' => '110'])], 'nota_programas' => 'Nota sintética.'])
        ->call('guardar')
        ->assertHasNoFormErrors();

    expect(seccionPublicada('programas'))->toContain('Programa sintético', 'Lunes 1 de febrero', 'S/ 25.50', 'S/ 110.00', 'S/ 135.50', 'Nota sintética.')->not->toContain('ciclo acelerado');
});

it('keeps the programs staff wrote once fees are registered, unlike the ones published with the system', function (): void {
    Tarifa::factory()->create(['vigente_desde' => '2026-03-01']);
    expect(seccionPublicada('programas'))->toBe('');

    app(GuardarTextosDePortada::class)(centroConCambios(['programas' => [filaDelCentro('programas', ['nombre' => 'Programa sintético'])]]), $this->encargado);
    expect(seccionPublicada('programas'))->toContain('Programa sintético');
});

it('changes the WhatsApp number everywhere, also in the news, and shares one list of links', function (): void {
    Livewire::actingAs($this->encargado)->test(EditarContenidoDePortada::class)
        ->fillForm(['whatsapp' => '912 345 678', 'redes' => [['etiqueta' => 'Canal sintético', 'url' => 'https://example.test/canal']]])
        ->call('guardar')
        ->assertHasNoFormErrors();

    $portada = $this->get('/')->assertSeeText('912 345 678')->assertDontSee('903317433', false)->assertDontSeeText('903 317 433')->getContent();

    preg_match('/<article id="vacaciones-utiles".*?<\/article>/s', $portada, $noticia);
    expect($noticia[0] ?? '')->toContain('https://wa.me/51912345678')
        ->and(substr_count($portada, 'href="https://example.test/canal"'))->toBe(2)
        ->and($portada)->not->toContain('https://www.tiktok.com/@cid.unasam');
});

it('publishes the procedures grouped as edited, with one requirement per line and the payment place', function (): void {
    app(GuardarTextosDePortada::class)(centroConCambios([
        'lugar_de_pago' => 'Pague en la caja sintética.',
        'tramites' => [
            filaDelCentro('tramites', ['grupo' => 'Grupo A', 'nombre' => 'Trámite uno', 'requisitos' => "Primero\n\n  Segundo  ", 'costo' => 'S/ 1.00 · S/ 2.00']),
            filaDelCentro('tramites', ['grupo' => 'Grupo B', 'nombre' => 'Trámite dos']),
            filaDelCentro('tramites', ['grupo' => 'Grupo A', 'nombre' => 'Trámite tres']),
        ],
    ]), $this->encargado);

    expect(seccionPublicada('tramites'))->toMatch('/Grupo A.*Trámite uno.*Primero Segundo.*Trámite tres.*Grupo B.*Trámite dos.*Pague en la caja sintética\./u')->not->toContain('Media beca')
        ->and(app(ConsultarTextosDePortada::class)()->centro->tramites[0]['requisitos'])->toBe(['Primero', 'Segundo'])
        ->and(seccionPublicada('costos'))->toContain('Pague en la caja sintética.');
});

it('offers the uploaded request form, replaces it and goes back to the one of the system when it is removed', function (): void {
    $guardar = fn (mixed $fut): ?string => app(GuardarTextosDePortada::class)(centroConCambios(['fut' => $fut]), $this->encargado)->fut;
    $primero = (string) $guardar(pdfSintetico());

    expect($primero)->toEndWith('.pdf');
    $this->get('/')->assertSee('href="'.Storage::disk('public')->url($primero).'"', false)->assertDontSee(RecursoPublico::url('documentos/fut-centro-de-idiomas.pdf'), false);

    $segundo = (string) $guardar(pdfSintetico());
    Storage::disk('public')->assertMissing($primero)->assertExists($segundo);

    expect($guardar(null))->toBeNull();
    Storage::disk('public')->assertMissing($segundo);
    $this->get('/')->assertSee('href="'.RecursoPublico::url('documentos/fut-centro-de-idiomas.pdf').'"', false);
});

it('publishes the edited languages with their photo, greeting and place on the globe', function (): void {
    $idiomas = centroConCambios()['idiomas'];
    Livewire::actingAs($this->encargado)->test(EditarContenidoDePortada::class)
        ->fillForm(['idiomas' => [
            [...$idiomas[1], 'saludo' => 'Salut', 'lugar' => 'Canadá'],
            ['nombre' => 'Chino', 'saludo' => 'Nǐ hǎo', 'lugar' => 'China', 'ciclos' => ['4', '4', '4'], 'foto_nueva' => [UploadedFile::fake()->image('china.jpg', 1000, 1500)]],
        ]])
        ->call('guardar')
        ->assertHasNoFormErrors();

    // The test helper fills the uploads first, so the rows are found by name.
    ['Francés' => $frances, 'Chino' => $chino] = array_column(app(ConsultarTextosDePortada::class)()->centro->idiomas, null, 'nombre');
    $portada = $this->get('/')->assertSeeText('Salut')->assertSeeText('Nǐ hǎo')->assertSee('45.4', false)->assertSee('116.4', false)->assertDontSeeText('Japonés');

    expect($frances['foto'])->toBe('images/portada/idiomas/frances.webp')
        ->and($chino['foto'])->toStartWith('portada/idiomas/')->and($chino['ciclos'])->toBe([4, 4, 4]);
    $portada->assertSee('src="'.Storage::disk('public')->url($chino['foto']).'"', false);

    app(GuardarTextosDePortada::class)(centroConCambios(['idiomas' => [$frances]]), $this->encargado);
    Storage::disk('public')->assertMissing($chino['foto']);
});

it('stores the new photo of a language on the row it was uploaded to, the others untouched', function (): void {
    $idiomas = centroConCambios()['idiomas'];
    $idiomas[2]['foto_nueva'] = UploadedFile::fake()->image('italia.png', 400, 500);
    app(GuardarTextosDePortada::class)(centroConCambios(['idiomas' => $idiomas]), $this->encargado);

    $guardados = app(ConsultarTextosDePortada::class)()->centro->idiomas;
    expect($guardados[2]['foto'])->toStartWith('portada/idiomas/')
        ->and(array_column($guardados, 'foto', 'nombre'))->toMatchArray(['Inglés' => 'images/portada/idiomas/ingles.webp', 'Alemán' => 'images/portada/idiomas/aleman.webp']);
});

it('refuses what the page could not show and keeps no file of it', function (Closure $cambios, string $mensaje): void {
    expect(fn () => app(GuardarTextosDePortada::class)(centroConCambios($cambios()), $this->encargado))->toThrow(ReglaDeNegocioIncumplida::class, $mensaje)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'a phone that is not a mobile' => [fn (): array => ['whatsapp' => '043640020'], '9 dígitos'],
    'a negative amount' => [fn (): array => ['programas' => [filaDelCentro('programas', ['pension' => '-1'])]], 'en soles'],
    'a date that does not exist' => [fn (): array => ['programas' => [filaDelCentro('programas', ['inicio' => '2027-02-30'])]], 'fecha de inicio válida'],
    'a procedure without requirements' => [fn (): array => ['tramites' => [filaDelCentro('tramites', ['requisitos' => " \n "])]], 'requisitos por trámite'],
    'a place outside the list' => [fn (): array => ['idiomas' => [filaDelCentro('idiomas', ['lugar' => 'Atlántida'])]], 'Elige de la lista'],
    'a language twice' => [fn (): array => ['idiomas' => [filaDelCentro('idiomas'), filaDelCentro('idiomas', ['nombre' => 'Ingles británico'])]], 'una sola vez'],
    'only one level of cycles' => [fn (): array => ['idiomas' => [filaDelCentro('idiomas', ['ciclos' => ['4', '', null]])]], 'tres niveles'],
    'the photo of something else' => [fn (): array => ['idiomas' => [filaDelCentro('idiomas', ['foto' => 'portada/ajena.webp'])]], 'cambió mientras editabas'],
    'a request form that is not a PDF, after a valid photo' => [fn (): array => ['foto_portada' => UploadedFile::fake()->image('p.jpg', 200, 100), 'fut' => UploadedFile::fake()->createWithContent('fut.pdf', 'texto')], 'El FUT debe ser un archivo PDF.'],
]);

it('previews the unsaved center data without saving it', function (): void {
    Livewire::actingAs($this->encargado)->test(EditarContenidoDePortada::class)
        ->fillForm(['whatsapp' => '912345678', 'fut' => [pdfSintetico()]])
        ->callAction('vistaPrevia')
        ->assertHasNoFormErrors();

    $this->actingAs($this->encargado)->get(route('panel.portada.vista-previa'))->assertOk()->assertSeeText('912 345 678')->assertSeeText('Las fotos y archivos nuevos se mostrarán después de guardar.');
    $this->get('/')->assertDontSeeText('912 345 678');
    expect(Storage::disk('public')->allFiles())->toBe([]);
});
