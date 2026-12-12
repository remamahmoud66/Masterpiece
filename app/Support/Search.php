<?php

namespace App\Support;

/**
 * The text a visitor types in a search box, ready for a SQL "LIKE" match anywhere in a column.
 * The search is matched as typed: % and _ are letters here, not "anything" (so "%" does not list everything).
 */
class Search
{
    public static function contains(?string $typed): string
    {
        return '%' . addcslashes((string) $typed, '\\%_') . '%';
    }
}
