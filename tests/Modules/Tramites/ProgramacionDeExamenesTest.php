<?php

declare(strict_types=1);

use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Academico\Models\EsquemaEvaluacion;
use App\Modules\Certificacion\Actions\GenerarDocumentoPdf;
use App\Modules\Certificacion\Enums\PermisoCertificacion;
use App\Modules\Certificacion\Enums\TipoDocumento;
use App\Modules\Certificacion\Models\Aprobacion;
use App\Modules\Certificacion\Models\Documento;
use App\Modules\Docencia\Models\Docente;
use App\Modules\Matricula\Actions\ProgramarExamenDeClasificacion;
use App\Modules\Matricula\Enums\EstadoSolicitudClasificacion;
use App\Modules\Matricula\Enums\PermisoClasificacion;
use App\Modules\Matricula\Filament\Resources\SolicitudesClasificacion\Pages\ViewSolicitudClasificacion;
use App\Modules\Matricula\Models\SolicitudClasificacion;
use App\Modules\Personas\Models\Persona;
use App\Modules\Tramites\Actions\AvanzarTramite;
use App\Modules\Tramites\Actions\FinalizarTramite;
use App\Modules\Tramites\Actions\ProgramarExamenDelTramite;
use App\Modules\Tramites\Actions\SolicitarTramite;
use App\Modules\Tramites\Data\DatosDeResolucion;
use App\Modules\Tramites\Data\DatosDeSolicitud;
use App\Modules\Tramites\Enums\AccionFinal;
use App\Modules\Tramites\Enums\PermisoTramite;
use App\Modules\Tramites\Filament\Resources\Tramites\Pages\ViewTramite;
use App\Modules\Tramites\Livewire\MisTramites;
use App\Modules\Tramites\Models\Movimiento;
use App\Modules\Tramites\Models\TipoTramite;
use App\Modules\Tramites\Models\Tramite;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Exceptions\ReglaDeNegocioIncumplida;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Tests\Support\ActasFinales;
use Tests\Support\PortalDocente;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 09:00', 'America/Lima'));
    $this->quechua = ActasFinales::planDeEstudios('Quechua', [6, 6, 6]);
    $this->alumno = User::factory()->create();
    $this->persona = Persona::factory()->create(['user_id' => $this->alumno->id, 'apellido_paterno' => 'Prueba', 'apellido_materno' => 'Uno', 'nombres' => 'Ana']);
    $this->personal = User::factory()->create()->givePermissionTo([User::ADMIN_PANEL_PERMISSION, ...PermisoTramite::valores(), PermisoCertificacion::Documentos->value, ...PermisoClasificacion::valores()]);
    [, $this->docente] = PortalDocente::docente();
    $this->docente->idiomas()->create(['idioma_id' => $this->quechua->id, 'nivel_maximo' => NivelCurricular::Intermedio]);
    Persona::query()->whereKey($this->docente->persona_id)->update(['apellido_paterno' => 'Vega', 'apellido_materno' => 'Ríos', 'nombres' => 'Carlos']);
    EsquemaEvaluacion::factory()->create(['vigente_desde' => '2020-01-01', 'nota_minima_aprobatoria' => '15.00']);
});

function tramiteConExamen(AccionFinal $accion = AccionFinal::Suficiencia, string $nivel = 'basico'): Tramite
{
    $tipo = TipoTramite::factory()->sinTasa()->create(['nombre' => 'Trámite con examen', 'accion_final' => $accion]);
    $tramite = app(SolicitarTramite::class)(test()->persona->id, $tipo->id, new DatosDeSolicitud(idioma: 'Quechua', nivel: $nivel));
    app(AvanzarTramite::class)($tramite->id, test()->personal);

    return $tramite->refresh();
}

function programar(Tramite $tramite, string $cuando = '2027-01-15 10:00', ?Docente $docente = null, ?string $registro = 'inf14'): Tramite
{
    return app(ProgramarExamenDelTramite::class)($tramite->id, test()->personal, CarbonImmutable::parse($cuando, 'America/Lima'), ($docente ?? test()->docente)->id, $registro);
}

it('schedules the proficiency exam with its teacher, time and register number, and tells the student', function (): void {
    $tramite = programar(tramiteConExamen())->refresh();

    expect($tramite)->examen_docente->toBe('Vega Ríos, Carlos')->examen_docente_id->toBe($this->docente->id)->examen_registro->toBe('inf14')
        ->and($tramite->examen_en?->setTimezone('America/Lima')->format('Y-m-d H:i'))->toBe('2027-01-15 10:00')
        ->and(Movimiento::query()->where('tramite_id', $tramite->id)->latest('id')->value('comentario'))->toBe('Examen programado: 15 de enero de 2027, 10:00, con Vega Ríos, Carlos.');

    $this->actingAs($this->alumno);
    Livewire::test(MisTramites::class)->assertSee('Tu examen:')->assertSee('15 de enero de 2027, 10:00, con Vega Ríos, Carlos');

    programar($tramite, '2027-01-16 08:30');
    $movimientos = Movimiento::query()->where('tramite_id', $tramite->id)->count();
    programar($tramite, '2027-01-16 08:30', registro: 'inf15');

    expect(Movimiento::query()->where('tramite_id', $tramite->id)->latest('id')->value('comentario'))->toBe('Examen reprogramado: 16 de enero de 2027, 08:30, con Vega Ríos, Carlos.')
        ->and(Movimiento::query()->where('tramite_id', $tramite->id)->count())->toBe($movimientos)
        ->and($tramite->refresh()->examen_registro)->toBe('inf15');
});

it('refuses to schedule in the past, with a teacher not enabled, without permission or on a trámite without exam', function (): void {
    $tramite = tramiteConExamen();
    $avanzado = tramiteConExamen(nivel: 'avanzado');
    $sinExamen = tramiteConExamen(AccionFinal::Ninguna);

    expect(fn (): Tramite => programar($tramite, '2027-01-09 10:00'))->toThrow(ReglaDeNegocioIncumplida::class, 'El examen se programa para hoy o una fecha posterior.')
        ->and(fn (): Tramite => programar($avanzado))->toThrow(ReglaDeNegocioIncumplida::class, 'Elige un docente activo y habilitado para el idioma y el nivel del examen.')
        ->and(fn (): Tramite => programar($sinExamen))->toThrow(ReglaDeNegocioIncumplida::class, 'Este trámite no lleva examen.')
        ->and(fn (): Tramite => app(ProgramarExamenDelTramite::class)($tramite->id, User::factory()->create(), CarbonImmutable::now(), $this->docente->id))->toThrow(ReglaDeNegocioIncumplida::class, 'No tienes permiso para atender trámites.')
        ->and($tramite->refresh()->examen_en)->toBeNull();
});

it('issues the proficiency record of a passed exam with its grade, day, cycles and hours, dated on the scheduled day', function (): void {
    $tramite = programar(tramiteConExamen());
    $this->travelTo(CarbonImmutable::parse('2027-01-18 09:00', 'America/Lima'));

    app(FinalizarTramite::class)($tramite->id, $this->personal, resolucion: new DatosDeResolucion(nota: '17'));

    $documento = Documento::query()->sole();
    expect($tramite->refresh()->documento_id)->toBe($documento->id)
        ->and($documento)->tipo->toBe(TipoDocumento::ConstanciaSuficiencia)->persona_id->toBe($this->persona->id)->nota_final->toBe('17.00')->horas_lectivas->toBe(360)
        ->and($documento->detalle)->toMatchArray(['nota' => '17.00', 'nota_minima' => '15.00', 'fecha_examen' => '2027-01-15', 'ciclos_del_nivel' => 6, 'horas_del_nivel' => 360])
        ->and(Aprobacion::query()->get()->every(fn (Aprobacion $fila): bool => $fila->fecha->toDateString() === '2027-01-15'))->toBeTrue();

    $pdf = app(GenerarDocumentoPdf::class)($documento->id);
    expect(preg_replace('/\s+/', ' ', view($pdf->viewName, $pdf->viewData)->render()))->toContain(
        'HACE CONSTAR:', 'PRUEBA UNO, ANA', 'Examen de Suficiencia del Idioma QUECHUA, nivel BÁSICO', '17 (Diecisiete)', '15/01/2027',
        'Seis (6) ciclos, siendo la nota mínima aprobatoria de Quince (15)', '<strong>360</strong> horas académicas',
    );

    $this->get(route('verificacion.documento', $documento->codigo))->assertOk()->assertSee('Constancia de examen de suficiencia')->assertSee('Nota: 17');
});

it('issues nothing for a failed exam and refuses a day outside the request and today', function (): void {
    $tramite = tramiteConExamen();
    $finalizar = fn (string $nota, string $fecha): Tramite => app(FinalizarTramite::class)($tramite->id, $this->personal, resolucion: new DatosDeResolucion(nota: $nota, fechaExamen: CarbonImmutable::parse($fecha)));

    expect(fn (): Tramite => $finalizar('17', '2027-01-11'))->toThrow(ReglaDeNegocioIncumplida::class, 'La fecha del examen debe estar entre el 10/01/2027 y hoy.')
        ->and(fn (): Tramite => $finalizar('17', '2027-01-09'))->toThrow(ReglaDeNegocioIncumplida::class, 'La fecha del examen debe estar entre el 10/01/2027 y hoy.');

    $finalizar('14.99', '2027-01-10');

    expect($tramite->refresh()->documento_id)->toBeNull()->and(Documento::query()->count())->toBe(0)->and(Aprobacion::query()->count())->toBe(0);
});

it('schedules a placement exam up to the day the request expires and shows it to the student', function (): void {
    $solicitud = SolicitudClasificacion::factory()->create(['persona_id' => $this->persona->id, 'idioma_id' => $this->quechua->id, 'vence_en' => '2027-01-20']);
    $programar = fn (string $cuando): SolicitudClasificacion => app(ProgramarExamenDeClasificacion::class)($solicitud->id, $this->personal, CarbonImmutable::parse($cuando, 'America/Lima'), $this->docente->id, 'infoct25');

    expect(fn (): SolicitudClasificacion => $programar('2027-01-21 08:00'))->toThrow(ReglaDeNegocioIncumplida::class, 'La solicitud vence el 20/01/2027: programa el examen hasta ese día.');

    $programar('2027-01-20 23:00');

    expect($solicitud->refresh())->examen_docente->toBe('Vega Ríos, Carlos')->examen_registro->toBe('infoct25')->estado->toBe(EstadoSolicitudClasificacion::PendienteEvaluacion);

    $this->actingAs($this->alumno)->get(route('estudiante.clasificacion'))->assertOk()->assertSee('20/01/2027 23:00')->assertSee('Vega Ríos, Carlos');
});

it('schedules both kinds of exam from the panel, in Lima time', function (): void {
    $tramite = tramiteConExamen();
    $solicitud = SolicitudClasificacion::factory()->create(['persona_id' => $this->persona->id, 'idioma_id' => $this->quechua->id, 'vence_en' => '2027-01-20']);
    $datos = ['examen_en' => '2027-01-15 10:00', 'examen_docente_id' => $this->docente->id, 'examen_registro' => 'inf14'];
    $this->actingAs($this->personal);

    Livewire::test(ViewTramite::class, ['record' => $tramite->getRouteKey()])->callAction('programarExamen', $datos)->assertHasNoFormErrors()->assertNotified('Examen programado')->assertSee('15/01/2027 10:00');
    Livewire::test(ViewSolicitudClasificacion::class, ['record' => $solicitud->getRouteKey()])->callAction('programarExamen', $datos)->assertHasNoFormErrors()->assertNotified('Examen programado')->assertSee('15/01/2027 10:00');

    expect($tramite->refresh()->examen_en?->toIso8601String())->toBe('2027-01-15T15:00:00+00:00')
        ->and($solicitud->refresh()->examen_en?->toIso8601String())->toBe('2027-01-15T15:00:00+00:00');

    $this->travelTo(CarbonImmutable::parse('2027-01-15 12:00', 'America/Lima'));
    Livewire::test(ViewTramite::class, ['record' => $tramite->getRouteKey()])->callAction('finalizar', ['fecha_examen' => '2027-01-15', 'nota' => '16'])->assertHasNoFormErrors()->assertNotified('Trámite finalizado');

    expect($tramite->refresh()->documento_id)->not->toBeNull();
});
