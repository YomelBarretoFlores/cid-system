<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Filament\Docente\Pages;

use App\Modules\Docencia\Actions\ArmarHorarioDelDocente;
use App\Modules\Docencia\Contracts\DocenteDelUsuario;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

final class MiHorario extends Page
{
    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    #[\Override]
    protected static ?int $navigationSort = 2;

    #[\Override]
    protected static ?string $navigationLabel = 'Mi horario';

    #[\Override]
    protected static ?string $title = 'Mi horario';

    #[\Override]
    protected static ?string $slug = 'mi-horario';

    #[\Override]
    protected ?string $subheading = 'Las clases de la semana de los grupos que tienes a cargo, por periodo.';

    #[\Override]
    protected string $view = 'docencia::filament.docente.mi-horario';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $docenteId = app(DocenteDelUsuario::class)((int) auth()->id()) ?? abort(403);

        return ['horarios' => app(ArmarHorarioDelDocente::class)($docenteId)];
    }
}
