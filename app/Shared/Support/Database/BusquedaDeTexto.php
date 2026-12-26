<?php

declare(strict_types=1);

namespace App\Shared\Support\Database;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Searches of the panel tables. Filament compares every column with the accent-insensitive collation, which takes most
 * of the time on a large table; codes have no accents, and names use an expression an index can serve.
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
        return fn (Builder $query, string $search): Builder => $query->whereLike($columna, '%'.self::literal($search).'%');
    }

    /**
     * @param  literal-string  $columna
     * @return Closure(Builder<covariant \Illuminate\Database\Eloquent\Model>, string): Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    public static function porNombre(string $columna): Closure
    {
        return fn (Builder $query, string $search): Builder => $query->whereRaw(self::sinTildes($columna).' ILIKE ?', ['%'.self::literal($search).'%']);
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
        return addcslashes(Str::ascii(trim($termino)), '\\%_');
    }
}
