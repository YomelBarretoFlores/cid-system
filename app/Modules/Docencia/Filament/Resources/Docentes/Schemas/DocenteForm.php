<?php

declare(strict_types=1);

namespace App\Modules\Docencia\Filament\Resources\Docentes\Schemas;

use App\Modules\Academico\Contracts\CatalogoDeIdiomas;
use App\Modules\Academico\Data\IdiomaDelCatalogo;
use App\Modules\Academico\Enums\NivelCurricular;
use App\Modules\Docencia\Data\DatosDeDocente;
use App\Modules\Docencia\Data\IdiomaHabilitado;
use App\Modules\Docencia\Models\Banco;
use App\Modules\Docencia\Models\CondicionLaboral;
use App\Modules\Docencia\Models\Docente;
use App\Modules\Docencia\Models\DocenteIdioma;
use App\Modules\Docencia\Models\GradoAcademico;
use App\Modules\Personas\Contracts\EtiquetasDePersonas;
use App\Modules\Personas\Contracts\FormularioDePersona;
use App\Shared\Support\Filament\CamposDeContrasenaDeOficina;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

final class DocenteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Persona')
                    ->description('Busca por su documento de identidad. Si aún no está registrada, completa sus datos aquí mismo.')
                    ->schema(fn (): array => app(FormularioDePersona::class)->campos())
                    ->visibleOn('create'),
                Section::make('Docente')
                    ->columns(2)
                    ->schema([
                        Select::make('persona_id')
                            ->label('Persona')
                            ->options(fn (?Docente $record): array => $record instanceof Docente ? app(EtiquetasDePersonas::class)([$record->persona_id]) : [])
                            ->disabled()
                            ->visibleOn('edit')
                            ->columnSpanFull(),
                        TextInput::make('correo_institucional')->label('Correo institucional')->email()->maxLength(120)->helperText('Opcional: los locadores de servicio no tienen.'),
                        Select::make('condicion_laboral_id')->label('Condición laboral')->options(fn (?Docente $record): array => self::opciones(CondicionLaboral::query(), $record?->condicion_laboral_id))->default(fn (): ?int => self::condicionPorDefecto())->placeholder('Sin registrar'),
                        Select::make('grado_academico_id')->label('Grado académico')->options(fn (?Docente $record): array => self::opciones(GradoAcademico::query(), $record?->grado_academico_id))->placeholder('Sin registrar')->helperText('Define el costo por hora.'),
                    ]),
                Section::make('Datos para el expediente')
                    ->description('Opcionales al registrar; complétalos antes de su primer expediente de horas.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('ruc')->label('RUC')->length(11),
                        Select::make('banco')->label('Banco')->options(fn (?Docente $record): array => self::bancos($record?->banco))->placeholder('Sin registrar')->requiredWith('cuenta_bancaria'),
                        TextInput::make('cuenta_bancaria')->label('Número de cuenta')->maxLength(30)->requiredWith('banco')->password()->revealable(),
                    ]),
                Section::make('Perfil académico')
                    ->schema([
                        Repeater::make('idiomas')
                            ->label('Idiomas habilitados para dictar')
                            ->addActionLabel('Habilitar otro idioma')
                            ->columns(2)
                            ->defaultItems(0)
                            ->schema([
                                Select::make('idioma_id')->label('Idioma')->options(fn (): array => self::idiomas())->distinct()->required(),
                                Select::make('nivel_maximo')->label('Nivel máximo autorizado')->options(self::niveles())->required(),
                            ]),
                    ]),
                Section::make('Cuenta de acceso')
                    ->description('Con ella el docente ingresa a su panel. También puedes crearla después desde su ficha.')
                    ->columns(2)
                    ->visibleOn('create')
                    ->schema([
                        Toggle::make('crear_cuenta')->label('Crear ahora su cuenta de acceso')->helperText('Su usuario será su número de documento.')->live()->columnSpanFull(),
                        Group::make(CamposDeContrasenaDeOficina::campos('al docente'))->columns(2)->columnSpanFull()
                            ->visible(fn (Get $get): bool => (bool) $get('crear_cuenta')),
                    ]),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function estado(Docente $docente): array
    {
        return [
            ...$docente->only(['persona_id', 'correo_institucional', 'ruc', 'banco', 'cuenta_bancaria']),
            'condicion_laboral_id' => $docente->condicion_laboral_id,
            'grado_academico_id' => $docente->grado_academico_id,
            'idiomas' => $docente->idiomas()->orderBy('id')->get()
                ->map(fn (DocenteIdioma $idioma): array => ['idioma_id' => $idioma->idioma_id, 'nivel_maximo' => $idioma->nivel_maximo->value])
                ->all(),
        ];
    }

    /**
     * Active items, plus the inactive one the teacher already has so editing keeps it.
     *
     * @param  Builder<CondicionLaboral>|Builder<GradoAcademico>  $catalogo
     * @return array<int, string>
     */
    private static function opciones(Builder $catalogo, ?int $actual): array
    {
        return $catalogo->where(fn (Builder $consulta): Builder => $consulta->where('activo', true)->when($actual !== null, fn (Builder $o): Builder => $o->orWhereKey($actual)))
            ->orderBy('orden')->orderBy('nombre')->pluck('nombre', 'id')->all();
    }

    // CILN hires its teachers as service providers, so the form proposes that condition while it stays active.
    private static function condicionPorDefecto(): ?int
    {
        $id = CondicionLaboral::query()->where('codigo', 'tercero')->where('activo', true)->value('id');

        return is_int($id) ? $id : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function datos(array $data, ?int $personaId = null): DatosDeDocente
    {
        $idiomas = is_array($data['idiomas'] ?? null) ? $data['idiomas'] : [];

        return new DatosDeDocente(
            personaId: $personaId ?? self::entero($data['persona_id'] ?? null),
            correoInstitucional: is_string($data['correo_institucional'] ?? null) ? $data['correo_institucional'] : null,
            ruc: self::texto($data['ruc'] ?? null),
            banco: self::texto($data['banco'] ?? null),
            cuentaBancaria: self::texto($data['cuenta_bancaria'] ?? null),
            condicionLaboralId: is_numeric($data['condicion_laboral_id'] ?? null) ? (int) $data['condicion_laboral_id'] : null,
            gradoAcademicoId: is_numeric($data['grado_academico_id'] ?? null) ? (int) $data['grado_academico_id'] : null,
            idiomas: array_values(array_map(fn (mixed $fila): IdiomaHabilitado => new IdiomaHabilitado(
                self::entero(is_array($fila) ? ($fila['idioma_id'] ?? null) : null),
                NivelCurricular::from(self::texto(is_array($fila) ? ($fila['nivel_maximo'] ?? null) : null)),
            ), $idiomas)),
        );
    }

    /**
     * @return array<int, string>
     */
    private static function idiomas(): array
    {
        return array_column(array_map(fn (IdiomaDelCatalogo $idioma): array => [$idioma->id, $idioma->nombre], app(CatalogoDeIdiomas::class)()), 1, 0);
    }

    /**
     * @return array<string, string>
     */
    private static function niveles(): array
    {
        return array_column(array_map(fn (NivelCurricular $nivel): array => [$nivel->value, $nivel->etiqueta()], NivelCurricular::cases()), 1, 0);
    }

    /**
     * Active banks, plus the inactive one the teacher already has so editing keeps it.
     *
     * @return array<string, string>
     */
    private static function bancos(?string $actual): array
    {
        return Banco::query()->where(fn (Builder $consulta): Builder => $consulta->where('activo', true)->when($actual !== null, fn (Builder $o): Builder => $o->orWhere('codigo', $actual)))
            ->orderBy('orden')->orderBy('nombre')->pluck('nombre', 'codigo')->all();
    }

    private static function entero(mixed $valor): int
    {
        return is_numeric($valor) ? (int) $valor : 0;
    }

    private static function texto(mixed $valor): string
    {
        return is_string($valor) ? $valor : '';
    }
}
