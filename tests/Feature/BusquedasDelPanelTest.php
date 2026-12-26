<?php

declare(strict_types=1);

use App\Modules\Certificacion\Enums\PermisoCertificacion;
use App\Modules\Certificacion\Filament\Resources\Documentos\Pages\ListDocumentos;
use App\Modules\Certificacion\Models\Documento;
use App\Modules\Pagos\Enums\PermisoPago;
use App\Modules\Pagos\Filament\Resources\Pagos\Pages\ListPagos;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Personas\Models\Persona;
use App\Modules\Tramites\Enums\PermisoTramite;
use App\Modules\Tramites\Filament\Resources\Tramites\Pages\ListTramites;
use App\Modules\Tramites\Models\Tramite;
use App\Shared\Auth\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function constanciaDeNotasDe(string $nombre): Documento
{
    return Documento::query()->create([
        'codigo' => 'CILN-'.fake()->unique()->regexify('[A-Z0-9]{10}'), 'tipo' => 'constancia_notas', 'persona_id' => Persona::factory()->create()->id,
        'estudiante_nombre' => $nombre, 'estudiante_documento' => 'DNI 11111111', 'idioma' => 'Inglés', 'nivel' => 'basico', 'detalle' => [],
        'emitido_por' => User::factory()->create()->id, 'emitido_en' => now(),
    ]);
}

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, ...PermisoPago::valores(), ...PermisoTramite::valores(), ...PermisoCertificacion::valores()]));
});

it('finds a payment by part of its operation number in any case, or by its person', function (string $termino): void {
    $persona = Persona::factory()->create(['apellido_paterno' => 'Núñez', 'apellido_materno' => null, 'nombres' => 'Iván', 'numero_documento' => '45678901']);
    $buscado = Pago::factory()->create(['persona_id' => $persona->id, 'numero_operacion' => 'OP-77A21']);
    $otro = Pago::factory()->create(['numero_operacion' => 'OP-10000', 'persona_id' => Persona::factory()->create(['apellido_paterno' => 'Rojas', 'apellido_materno' => 'Vega', 'nombres' => 'Luz', 'numero_documento' => '11111111'])->id]);

    Livewire::test(ListPagos::class)->searchTable($termino)->assertCanSeeTableRecords([$buscado])->assertCanNotSeeTableRecords([$otro]);
})->with(['número' => '77A21', 'minúsculas' => '77a21', 'apellido con tilde' => 'núñez', 'sin tilde' => 'nunez ivan', 'documento' => '456789']);

it('finds an operation number by the exact letters it was stored with', function (): void {
    $pago = Pago::factory()->create(['numero_operacion' => 'OP-Ñ9']);

    Livewire::test(ListPagos::class)->searchTable('OP-Ñ9')->assertCanSeeTableRecords([$pago]);
});

it('takes the wildcards typed in a search as plain text', function (): void {
    $pago = Pago::factory()->create(['numero_operacion' => 'OP-1']);

    Livewire::test(ListPagos::class)->searchTable('O%1')->assertCanNotSeeTableRecords([$pago]);
});

it('finds a procedure by its code in any case', function (): void {
    [$buscado, $otro] = [Tramite::factory()->create(['codigo' => 'TR-2027-000777']), Tramite::factory()->create(['codigo' => 'TR-2027-000001'])];

    Livewire::test(ListTramites::class)->searchTable('tr-2027-000777')->assertCanSeeTableRecords([$buscado])->assertCanNotSeeTableRecords([$otro]);
});

it('finds a document by a name with any diacritic, typed without it', function (string $nombre, string $termino): void {
    [$buscado, $otro] = [constanciaDeNotasDe($nombre), constanciaDeNotasDe('Rojas Vega, Luz')];

    Livewire::test(ListDocumentos::class)->searchTable($termino)->assertCanSeeTableRecords([$buscado])->assertCanNotSeeTableRecords([$otro]);
})->with([['Gonçalves Lima, João', 'goncalves joao'], ['Núñez Dvořák, Iván', 'nunez dvorak']]);

it('does not compare codes with the accent-insensitive collation, the slow part of these searches', function (string $pagina): void {
    DB::enableQueryLog();
    Livewire::test($pagina)->searchTable('ABC123');

    expect(collect(DB::getQueryLog())->pluck('query')->filter(fn (string $consulta): bool => str_contains($consulta, 'sin_tildes'))->all())->toBe([]);
})->with(['pagos' => ListPagos::class, 'trámites' => ListTramites::class]);

it('keeps the name and document searches on their indexes', function (): void {
    DB::statement('set local enable_seqscan = off');
    $consulta = Persona::query()->coincideCon('quispe')->select('id');
    $plan = collect(DB::select('explain '.$consulta->toSql(), $consulta->getBindings()))->pluck('QUERY PLAN')->implode("\n");

    expect($plan)->toContain('per_personas_nombre_sin_tildes_index')->toContain('per_personas_numero_documento_index');
});
