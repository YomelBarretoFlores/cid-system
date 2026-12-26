<?php

declare(strict_types=1);

namespace App\Shared\Support\Database;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Searches of the panel tables. Filament compares every column with the accent-insensitive collation, which takes most
 * of the time on a large table and means nothing for a code. The person search uses an expression an index can serve.
 */
final class BusquedaDeTexto
{
    private const string CON_TILDE = 'ÁÀÄÂÉÈËÊÍÌÏÎÓÒÖÔÚÙÜÛÑáàäâéèëêíìïîóòöôúùüûñ';

    private const string SIN_TILDE = 'AAAAEEEEIIIIOOOOUUUUNaaaaeeeeiiiioooouuuun';

    /**
     * @return Closure(Builder<covariant \Illuminate\Database\Eloquent\Model>, string): Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    public static function porCodigo(string $columna): Closure
    {
        return fn (Builder $query, string $search): Builder => $query->where(fn (Builder $coincidencia): Builder => $coincidencia
            ->whereLike($columna, '%'.self::literal($search).'%')
            ->when(! Str::isAscii($search), fn (Builder $sinTildes): Builder => $sinTildes->orWhereLike($columna, '%'.self::literal(Str::ascii($search)).'%')));
    }

    /**
     * The letters are written in the SQL, not bound: an index on the expression only serves a query that repeats it literally.
     *
     * @param  literal-string  $expresion
     * @return literal-string
     */
    public static function sinTildes(string $expresion): string
    {
        return "translate({$expresion}, '".self::CON_TILDE."', '".self::SIN_TILDE."')";
    }

    public static function literal(string $termino): string
    {
        return addcslashes(trim($termino), '\\%_');
    }
}
