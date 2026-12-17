<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

// The search typed above a list, read the same way on every page.
final class SearchTerm
{
    public const MAX = 100;

    // A crafted URL such as ?search[]=x counts as no search; a very long one is cut to 100 characters.
    public static function from(Request $request, string $key = 'search'): string
    {
        $term = $request->query($key);

        return is_string($term) ? mb_substr(trim($term), 0, self::MAX) : '';
    }

    // A LIKE pattern for "contains". % and _ typed by someone mean themselves, not "anything".
    public static function contains(string $term): string
    {
        return '%'.addcslashes($term, '%_\\').'%';
    }

    /**
     * Adds "<column> contains <term>" to a query. The escape character is named, because MySQL
     * assumes a backslash but SQLite (the tests) doesn't. $column comes from code, never from input;
     * the term is always a binding.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function whereContains(Builder $query, string $column, string $term, string $boolean = 'and'): Builder
    {
        return $query->whereRaw("{$column} like ? escape ?", [self::contains($term), '\\'], $boolean);
    }
}
