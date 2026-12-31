<?php

declare(strict_types=1);

use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Academico\Filament\Resources\Grupos\Pages\CreateGrupo;
use App\Modules\Academico\Filament\Resources\Grupos\Pages\ListGrupos;
use App\Modules\Academico\Models\Ciclo;
use App\Modules\Academico\Models\Grupo;
use App\Modules\Academico\Models\Idioma;
use App\Shared\Auth\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Livewire\Livewire;

it('uses the panel dropdown instead of the browser select in table filters too', function (): void {
    Filament::setCurrentPanel('admin');

    expect(SelectFilter::make('estado')->isNative())->toBeFalse()
        ->and(TernaryFilter::make('activo')->isNative())->toBeFalse();
});

it('offers every option of a list with more than fifty', function (): void {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, 'academico.ver', 'academico.gestionar']));
    $idiomas = collect(['Inglés', 'Portugués', 'Francés', 'Italiano', 'Quechua'])->map(fn (string $nombre): Idioma => Idioma::factory()->create(['nombre' => $nombre]));
    $idiomas->crossJoin(range(1, 12))->each(fn (array $par): Ciclo => Ciclo::query()->forceCreate([
        'idioma_id' => $par[0]->id, 'numero' => $par[1], 'nombre' => "Ciclo {$par[1]}", 'nivel' => NivelCurricular::Basico, 'horas_lectivas' => 60, 'activo' => true,
    ]));
    $ciclos = Ciclo::query()->orderBy('idioma_id')->orderBy('numero')->get();

    Livewire::test(CreateGrupo::class)->assertFormFieldExists('ciclo_id', fn (Select $campo): bool => array_keys($campo->getOptions()) === $ciclos->pluck('id')->all()
        && $campo->getOptionsLimit() >= $ciclos->count()
        && $campo->isSearchable());

    expect(SelectFilter::make('periodo')->getOptionsLimit())->toBeGreaterThanOrEqual($ciclos->count());
});

it('names the default order of card grids instead of showing a dash', function (): void {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, 'academico.ver']));
    Grupo::factory()->create();

    Livewire::test(ListGrupos::class)->assertSeeHtml('Predeterminado');
});

it('gives the teacher panel its own theme on top of the staff one', function (): void {
    expect(Filament::getPanel('docente')->getViteTheme())->toBe('resources/css/filament/docente/theme.css')
        ->and(Filament::getPanel('admin')->getViteTheme())->toBe('resources/css/filament/admin/theme.css')
        ->and((string) file_get_contents(resource_path('css/filament/docente/theme.css')))->toContain("@import '../admin/theme.css';");
});
