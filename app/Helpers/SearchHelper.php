<?php

namespace App\Helpers;

class SearchHelper
{
    public static function escapeLikeWildcards(string $value): string
    {
        return str_replace(['%', '_'], ['\\%', '\\_'], $value);
    }
}
