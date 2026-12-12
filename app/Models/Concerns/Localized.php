<?php

namespace App\Models\Concerns;

/**
 * Tables keep two columns for text: "name" (English) and "name_ar" (Arabic).
 * localized('name') returns the one that matches the current language.
 */
trait Localized
{
    public function localized(string $field): ?string
    {
        if (app()->getLocale() === 'ar' && ! empty($this->{$field . '_ar'})) {
            return $this->{$field . '_ar'};
        }

        return $this->{$field};
    }
}
