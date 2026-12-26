<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * Bytes that are not text (a broken copy, a robot) are replaced with "?" before anything reads them:
 * the database and JSON both refuse them, which used to end in an error page.
 */
class CleanText extends TransformsRequest
{
    protected function transform($key, $value)
    {
        return is_string($value) ? mb_scrub($value, 'UTF-8') : $value;
    }
}
