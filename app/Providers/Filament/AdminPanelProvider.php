<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Shared\Audit\Filament\Resources\Auditoria\RegistroDeAuditoriaResource;
use App\Shared\Audit\Http\Middleware\EstablecerContextoAuditoria;
use App\Shared\Auth\Filament\AutenticacionPorApp;
use App\Shared\Auth\Filament\EditarPerfil;
use App\Shared\Auth\Filament\IngresarAlPanel;
use App\Shared\Auth\Filament\Resources\Roles\RolResource;
use App\Shared\Auth\Filament\Resources\Usuarios\UsuarioResource;
use App\Shared\Auth\Http\Middleware\ExigirDobleFactorSiEsObligatorio;
use App\Shared\Auth\Http\Middleware\ProtegerSesionDelPanel;
use App\Shared\Parametros\Filament\EditarParametrosDelSistema;
use App\Shared\Support\Filament\Inicio;
use App\Shared\Ui\Filament\Clusters\Configuracion;
use App\Shared\Ui\Filament\Clusters\Reportes;
use Filament\Enums\GlobalSearchPosition;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Http\Middleware\Authenticate;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class AdminPanelProvider extends PanelProvider
{
    // Filament shows only the first 50 options, and the cycles or periods past that number could not be chosen at all.
    private const int OPCIONES_POR_LISTA = 500;

    public function boot(): void
    {
        FilamentTimezone::set('America/Lima');
        DatePicker::configureUsing(fn (DatePicker $campo): DatePicker => $campo->native(false)->format('Y-m-d')->displayFormat('j M Y')->firstDayOfWeek(1)->prefixIcon(Heroicon::OutlinedCalendar, isInline: true));
        Select::configureUsing(fn (Select $campo): Select => $campo->native(false)->optionsLimit(self::OPCIONES_POR_LISTA));
        SelectFilter::configureUsing(fn (SelectFilter $filtro): SelectFilter => $filtro->native(false)->optionsLimit(self::OPCIONES_POR_LISTA));
        Table::configureUsing(fn (Table $tabla): Table => $tabla->defaultSortOptionLabel('Predeterminado'));
    }

    public function panel(Panel $panel): Panel
    {
        $panel = AparienciaDelPanel::aplicar($panel->default()->id('admin')->path('admin'), 'UNASAM · PANEL')
            ->globalSearch(position: GlobalSearchPosition::Sidebar)
            ->globalSearchKeyBindings(['mod+k'])
            ->globalSearchFieldKeyBindingSuffix()
            ->login(IngresarAlPanel::class)
            ->spaUrlExceptions(['*/estudiante*', '*/docente*', '*/ingresar*'])
            ->profile(EditarPerfil::class, isSimple: false)
            // isRequired keeps the set-up page and the required hook registered; the setting decides per request whether it applies.
            ->multiFactorAuthentication([AutenticacionPorApp::make()->recoverable()->brandName('CILN - UNASAM')], isRequired: true)
            ->multiFactorAuthenticationRequiredMiddlewareName(ExigirDobleFactorSiEsObligatorio::class)
            ->strictAuthorization()
            ->pages([
                Configuracion::class,
                Reportes::class,
                Inicio::class,
                EditarParametrosDelSistema::class,
            ])
            // Discovery only scans the modules; the staff accounts and audit screens live in app/Shared.
            ->resources([
                UsuarioResource::class,
                RolResource::class,
                RegistroDeAuditoriaResource::class,
            ])
            ->navigationGroups(['Matrícula', 'Oferta académica', 'Pagos', 'Docencia', 'Certificación', 'Trámites', 'Administración', 'Seguridad'])
            ->authMiddleware([
                Authenticate::class,
                ProtegerSesionDelPanel::class,
                EstablecerContextoAuditoria::class,
            ], isPersistent: true);

        return AparienciaDelPanel::descubrir($panel);
    }
}
