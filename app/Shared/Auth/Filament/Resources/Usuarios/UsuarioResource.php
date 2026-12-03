<?php

declare(strict_types=1);

namespace App\Shared\Auth\Filament\Resources\Usuarios;

use App\Shared\Auth\Filament\CamposDePermisos;
use App\Shared\Auth\Filament\Resources\Usuarios\Pages\CreateUsuario;
use App\Shared\Auth\Filament\Resources\Usuarios\Pages\EditUsuario;
use App\Shared\Auth\Filament\Resources\Usuarios\Pages\ListUsuarios;
use App\Shared\Auth\Models\User;
use App\Shared\Support\Filament\CamposDeContrasenaDeOficina;
use App\Shared\Support\Filament\ClaveDeRegistroValidada;
use App\Shared\Support\Filament\TitulosEnMayusculaInicial;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;
use UnitEnum;

final class UsuarioResource extends Resource
{
    use ClaveDeRegistroValidada;
    use TitulosEnMayusculaInicial;

    #[\Override]
    protected static ?string $model = User::class;

    #[\Override]
    protected static ?string $slug = 'usuarios';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = 'Seguridad';

    #[\Override]
    protected static ?int $navigationSort = 1;

    #[\Override]
    protected static ?string $navigationLabel = 'Usuarios del personal';

    #[\Override]
    protected static ?string $modelLabel = 'usuario del personal';

    #[\Override]
    protected static ?string $pluralModelLabel = 'usuarios del personal';

    #[\Override]
    protected static ?string $recordTitleAttribute = 'name';

    #[\Override]
    protected static bool $isGloballySearchable = false;

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return User::query()
            // A deactivated staff account keeps its roles or permissions; a deactivated portal account has none and stays out of this list.
            ->where(fn (Builder $consulta): Builder => $consulta->permission(User::ADMIN_PANEL_PERMISSION)->orWhere(fn (Builder $baja): Builder => $baja->whereNotNull('desactivado_en')->where(fn (Builder $deStaff): Builder => $deStaff->whereHas('roles')->orWhereHas('permissions'))))
            ->with('roles');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')->label('Nombre')->required()->maxLength(255),
                self::campoDni(),
                TextInput::make('email')->label('Correo (opcional)')->email()->maxLength(255)
                    ->disabledOn('edit')
                    ->helperText('También podrá ingresar con su correo.')
                    ->rule(fn (string $operation): Closure => function (string $attribute, mixed $value, Closure $fail) use ($operation): void {
                        if ($operation === 'create' && is_string($value) && User::query()->where('email', User::normalizarCorreo($value))->exists()) {
                            $fail('Ya existe una cuenta con ese correo.');
                        }
                    }),
                ...array_map(fn (TextInput $campo): TextInput => $campo->visibleOn('create'), CamposDeContrasenaDeOficina::campos('a la persona')),
                Select::make('roles')->label('Roles')->multiple()->columnSpanFull()
                    ->options(fn (): array => Role::query()->where('guard_name', 'web')->orderBy('name')->pluck('name', 'id')->all()),
                CamposDePermisos::make('Permisos adicionales')->columnSpanFull(),
            ]);
    }

    private static function campoDni(): TextInput
    {
        return TextInput::make('usuario')->label('DNI')->maxLength(20)
            ->required(fn (string $operation, Get $get): bool => $operation === 'create' && blank($get('email')))
            ->validationMessages(['required' => 'Escribe el DNI o el correo de la cuenta.'])
            ->regex('/^\s*[A-Za-z0-9]{8,20}\s*$/')
            ->disabled(fn (?User $record): bool => $record?->usuario !== null)
            ->helperText('Con este número ingresará al panel. Una vez guardado no cambia.')
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && User::query()->where('usuario', User::normalizarUsuario($value))->exists()) {
                    $fail('Ya existe una cuenta con ese DNI.');
                }
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('usuario')->label('DNI')->searchable()->placeholder('—'),
                TextColumn::make('email')->label('Correo')->searchable()->placeholder('—'),
                TextColumn::make('roles.name')->label('Roles')->listWithLineBreaks()->placeholder('Sin roles'),
                TextColumn::make('estado')->label('Estado')
                    ->state(fn (User $record): string => $record->desactivado_en === null ? 'Activo' : 'Desactivado'),
                TextColumn::make('doble_factor')->label('Doble factor configurado')
                    ->state(fn (User $record): string => $record->getRawOriginal('app_authentication_secret') === null ? 'No' : 'Sí'),
            ])
            ->defaultSort('name')
            ->recordActions([EditAction::make(), ...AccionesDeUsuario::todas()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsuarios::route('/'),
            'create' => CreateUsuario::route('/create'),
            'edit' => EditUsuario::route('/{record}/edit'),
        ];
    }
}
