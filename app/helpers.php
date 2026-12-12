<?php

if (! function_exists('jod')) {
    /**
     * One money format for the whole site: 21 · 2.50 · 2.25 · 1.125
     * (whole numbers stay short, fractions show at least 2 decimals).
     */
    function jod($value): string
    {
        $value = round((float) $value, 3);
        if ($value == floor($value)) {
            return number_format($value, 0, '.', '');
        }
        $text = rtrim(number_format($value, 3, '.', ''), '0');

        return strlen(substr(strrchr($text, '.'), 1)) < 2 ? $text . '0' : $text;
    }
}
