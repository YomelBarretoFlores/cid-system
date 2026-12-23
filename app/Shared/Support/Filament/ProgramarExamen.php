<?php

declare(strict_types=1);

namespace App\Shared\Support\Filament;

use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

// The same «Programar examen» window for every request that takes one; each module adds its teachers and its business action.
final class ProgramarExamen
{
    public static function accion(): Action
    {
        return Action::make('programarExamen')
            ->label(fn (Model $record): string => $record->getAttribute('examen_en') === null ? 'Programar examen' : 'Reprogramar examen')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->modalDescription('El estudiante verá en su portal el día, la hora y el docente.')
            ->fillForm(fn (Model $record): array => [
                'examen_en' => $record->getAttribute('examen_en'),
                'examen_docente_id' => $record->getAttribute('examen_docente_id'),
                'examen_registro' => $record->getAttribute('examen_registro'),
            ])
            ->after(fn (Model $record): Model => $record->refresh());
    }

    /**
     * @param  array<int, string>  $docentes
     * @return list<Field>
     */
    public static function campos(array $docentes): array
    {
        return [
            DateTimePicker::make('examen_en')->label('Día y hora')->timezone('America/Lima')->seconds(false)->required(),
            Select::make('examen_docente_id')->label('Docente')->options($docentes)->searchable()->required()
                ->helperText('Docentes activos habilitados para el idioma.'),
            TextInput::make('examen_registro')->label('N.º de registro o informe')->maxLength(40)->helperText('Opcional.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{CarbonImmutable, int, ?string} day and time, teacher and register number, in the order the actions take them
     */
    public static function datos(array $data): array
    {
        return [
            CarbonImmutable::parse(is_string($data['examen_en'] ?? null) ? $data['examen_en'] : '', config()->string('app.timezone')),
            is_numeric($data['examen_docente_id'] ?? null) ? (int) $data['examen_docente_id'] : 0,
            is_string($data['examen_registro'] ?? null) ? $data['examen_registro'] : null,
        ];
    }
}
