<?php

declare(strict_types=1);

namespace App\Providers;

use App\Shared\Support\Database\ConectorPostgres;
use App\Shared\Support\Database\RegistroDeConsultasLentas;
use App\Shared\Support\Filament\FichaDePersonaEnElPanel;
use App\Shared\Support\Livewire\OlvidarErrorAlCorregir;
use App\Shared\Support\Pdf\DomPdfPorTramos;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind('db.connector.pgsql', fn (): ConectorPostgres => new ConectorPostgres(
            sinLimiteDeSentencia: $this->app->runningInConsole() && ConectorPostgres::liberaLimiteDeSentencia($_SERVER['argv'] ?? []),
        ));
        $this->app->singleton(FichaDePersonaEnElPanel::class);
        $this->app->singleton('laravel-pdf.driver.dompdf', fn (): DomPdfPorTramos => new DomPdfPorTramos(config()->array('laravel-pdf.dompdf')));
        // Livewire reads its component hooks when it boots, before this provider's boot().
        Livewire::componentHook(OlvidarErrorAlCorregir::class);
    }

    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        Model::shouldBeStrict(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());
        DB::listen(RegistroDeConsultasLentas::anotar(...));
    }
}
