<?php

declare(strict_types=1);

use App\Modules\Tramites\Actions\GuardarNoticia;
use App\Modules\Tramites\Enums\PermisoTramite;
use App\Modules\Tramites\Filament\Pages\EditarContenidoDePortada;
use App\Modules\Tramites\Filament\Resources\Noticias\NoticiaResource;
use App\Modules\Tramites\Filament\Resources\Noticias\Pages\CreateNoticia;
use App\Modules\Tramites\Filament\Resources\Noticias\Pages\EditNoticia;
use App\Modules\Tramites\Filament\Resources\Noticias\Pages\ListNoticias;
use App\Modules\Tramites\Models\Noticia;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-30 10:30', 'America/Lima'));
    $this->comunicador = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, PermisoTramite::Publicar->value]);
    Storage::fake('public');
});

/**
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function datosDeNoticia(array $cambios = []): array
{
    return ['titulo' => 'Aviso sintético', 'detalle' => 'Detalle sintético.', 'publicar_desde' => '2026-12-30', 'publicar_hasta' => null, 'activa' => true, 'afiches' => [], ...$cambios];
}

function noticiaEnLaPortada(string $codigo): string
{
    preg_match('/<(article|li) id="'.$codigo.'".*?<\/\1>/s', test()->get('/')->assertOk()->getContent(), $noticia);

    return $noticia[0] ?? '';
}

it('publishes a news item with its flyers from the panel, under an address to share', function (): void {
    $this->get('/')->assertDontSeeText('Matrícula sintética');

    Livewire::actingAs($this->comunicador)->test(CreateNoticia::class)
        ->fillForm(datosDeNoticia([
            'titulo' => 'Matrícula sintética', 'destino' => 'whatsapp', 'accion' => 'Escríbanos',
            'afiches' => [['imagen' => [UploadedFile::fake()->image('afiche.png', 2400, 3000)], 'descripcion' => 'Afiche sintético con fechas']],
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $noticia = Noticia::query()->where('codigo', 'noticia-matricula-sintetica')->sole();
    [$afiche] = $noticia->afiches;
    $publicada = noticiaEnLaPortada('noticia-matricula-sintetica');

    expect($publicada)->toContain('Matrícula sintética', '30 de diciembre de 2026', 'Escríbanos', 'href="https://wa.me/51903317433"', 'alt="Afiche sintético con fechas"')
        ->toContain('href="'.Storage::disk('public')->url($afiche['archivo']).'"')->toContain('src="'.Storage::disk('public')->url($afiche['miniatura']).'"')
        ->and([$afiche['ancho'], $afiche['alto']])->toBe([600, 750])
        ->and(getimagesizefromstring((string) Storage::disk('public')->get($afiche['archivo'])))->toMatchArray([0 => 1600, 1 => 2000, 'mime' => 'image/webp'])
        ->and(DB::table('aud_registros')->where(['tabla' => 'tra_noticias', 'operacion' => 'INSERT', 'registro_id' => $noticia->id])->count())->toBe(1);
});

it('shows a news item only from its first to its last day in Lima, and never while hidden', function (string $momento, bool $visible, bool $esperada, string $estado): void {
    $noticia = app(GuardarNoticia::class)(null, datosDeNoticia(['publicar_desde' => '2027-01-02', 'publicar_hasta' => '2027-01-03', 'activa' => $visible]), $this->comunicador);
    $this->travelTo(CarbonImmutable::parse($momento, 'America/Lima'));

    expect(noticiaEnLaPortada('noticia-aviso-sintetico') !== '')->toBe($esperada)
        ->and($noticia->refresh()->estado()->getLabel())->toBe($estado);
})->with([
    'the day before, late at night' => ['2027-01-01 23:50', true, false, 'Programada'],
    'the first day' => ['2027-01-02 00:05', true, true, 'Publicada'],
    'the last day, late at night' => ['2027-01-03 23:50', true, true, 'Publicada'],
    'the day after' => ['2027-01-04 00:05', true, false, 'Vencida'],
    'hidden' => ['2027-01-02 10:00', false, false, 'Oculta'],
]);

it('keeps the address of an edited item, its remaining flyers and their order, and deletes the pictures it dropped', function (): void {
    $crear = fn (int $n): array => ['imagen' => UploadedFile::fake()->image("{$n}.jpg", 300, 400), 'descripcion' => "Afiche {$n}"];
    $noticia = app(GuardarNoticia::class)(null, datosDeNoticia(['afiches' => [$crear(1), $crear(2)]]), $this->comunicador);
    [$primero, $segundo] = $noticia->afiches;

    app(GuardarNoticia::class)($noticia->id, datosDeNoticia(['titulo' => 'Otro título', 'afiches' => [$crear(3), ['archivo' => $segundo['archivo'], 'descripcion' => 'Afiche dos']]]), $this->comunicador);
    $noticia->refresh();

    expect($noticia->codigo)->toBe('noticia-aviso-sintetico')
        ->and(array_column($noticia->afiches, 'descripcion'))->toBe(['Afiche 3', 'Afiche dos'])
        ->and($noticia->afiches[1])->toEqual([...$segundo, 'descripcion' => 'Afiche dos']);
    Storage::disk('public')->assertMissing([$primero['archivo'], $primero['miniatura']])->assertExists([$segundo['archivo'], $segundo['miniatura']]);
});

it('opens the summer program in the panel with its nine flyers, and saving it leaves the page as it was', function (): void {
    $antes = noticiaEnLaPortada('vacaciones-utiles');
    $noticia = Noticia::query()->where('codigo', 'vacaciones-utiles')->sole();

    Livewire::actingAs($this->comunicador)->test(EditNoticia::class, ['record' => $noticia->id])
        ->assertSet('data.afiches', fn (array $afiches): bool => count($afiches) === 9)
        ->call('save')
        ->assertHasNoFormErrors();

    expect(noticiaEnLaPortada('vacaciones-utiles'))->toBe($antes)->not->toBe('');
});

it('gives a second item with the same title its own address', function (): void {
    app(GuardarNoticia::class)(null, datosDeNoticia(), $this->comunicador);

    expect(app(GuardarNoticia::class)(null, datosDeNoticia(), $this->comunicador)->codigo)->toBe('noticia-aviso-sintetico-2');
});

it('refuses what the page could not show, storing neither the item nor its pictures', function (array $cambios, string $mensaje): void {
    $antes = Noticia::query()->count();

    expect(fn () => app(GuardarNoticia::class)(null, datosDeNoticia($cambios), $this->comunicador))->toThrow(ReglaDeNegocioIncumplida::class, $mensaje)
        ->and(Noticia::query()->count())->toBe($antes)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'an ending before the start' => [['publicar_hasta' => '2026-12-29'], 'no puede ser anterior'],
    'a script as the address' => [['destino' => 'enlace', 'enlace' => 'javascript:alert(1)', 'accion' => 'Ver'], 'https://'],
    'a button without text' => [['destino' => 'whatsapp', 'accion' => ' '], 'el texto del botón'],
    'a flyer without description' => [['afiches' => [['imagen' => null, 'descripcion' => '']]], 'Describe cada afiche'],
    'a flyer of another item' => fn (): array => [['afiches' => [['imagen' => UploadedFile::fake()->image('a.png', 50, 50), 'descripcion' => 'Uno'], ['archivo' => 'noticias/ajeno.webp', 'descripcion' => 'Ajeno']]], 'ya no pertenece'],
    'a file that is not a picture' => fn (): array => [['afiches' => [['imagen' => UploadedFile::fake()->image('a.png', 50, 50), 'descripcion' => 'Uno'], ['imagen' => UploadedFile::fake()->createWithContent('b.png', '<?php echo 1;'), 'descripcion' => 'Dos']]], 'JPG, PNG o WebP'],
]);

it('lets staff who only publish news manage them, and nothing else of the page', function (): void {
    $this->actingAs($this->comunicador);
    Livewire::test(ListNoticias::class)->assertOk()->assertCanSeeTableRecords(Noticia::query()->get());

    expect(EditarContenidoDePortada::canAccess())->toBeFalse();
    $this->get('/')->assertSee('href="'.NoticiaResource::getUrl(panel: 'admin').'"', false)->assertDontSee('#seccion-', false);
});

it('keeps the news from staff without the permission', function (): void {
    $otro = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, PermisoTramite::Gestionar->value]);

    $this->actingAs($otro)->get(NoticiaResource::getUrl(panel: 'admin'))->assertForbidden();
    $this->get('/')->assertDontSee('href="'.NoticiaResource::getUrl(panel: 'admin').'"', false);
    expect(fn () => app(GuardarNoticia::class)(null, datosDeNoticia(), $otro))->toThrow(AuthorizationException::class);
});

it('folds the older announcements after the six most recent ones', function (): void {
    foreach (range(1, 3) as $n) {
        app(GuardarNoticia::class)(null, datosDeNoticia(['titulo' => "Reciente {$n}"]), $this->comunicador);
    }

    $portada = $this->get('/')->assertOk()->getContent();

    expect(strpos($portada, 'Reciente 1'))->toBeLessThan(strpos($portada, 'Noticias anteriores'))
        ->and(strpos($portada, 'id="noticia-matricula-del-ciclo-de-diciembre"'))->toBeGreaterThan(strpos($portada, 'Noticias anteriores'));
});
