<?php

namespace App\Support;

use Illuminate\Http\Request;

// The search typed above a list, read the same way on every page.
final class SearchTerm
{
    // A crafted URL such as ?search[]=x counts as no search.
    public static function from(Request $request, string $key = 'search'): string
    {
        $term = $request->query($key);

        return is_string($term) ? trim($term) : '';
    }

    // A LIKE pattern for "contains". % and _ typed by someone mean themselves, not "anything".
    public static function contains(string $term): string
    {
        return '%'.addcslashes($term, '%_\\').'%';
    }
}
