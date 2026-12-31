<?php

namespace App\Shared\Support;

use Illuminate\Database\Eloquent\Builder;

/** Searches for typed text, in which % and _ are ordinary characters. */
class LikeSearch
{
    /**
     * @param  Builder<*>  $query
     * @param  literal-string  $column  Never user input.
     */
    public static function orContains(Builder $query, string $column, string $text): void
    {
        self::orLike($query, $column, '%'.self::escape($text).'%');
    }

    /**
     * SQLite has no escape character unless one is named.
     *
     * @param  Builder<*>  $query
     * @param  literal-string  $column  Never user input.
     */
    public static function orLike(Builder $query, string $column, string $pattern): void
    {
        $query->orWhereRaw("{$column} like ? escape '!'", [$pattern]);
    }

    private static function escape(string $text): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
    }
}
