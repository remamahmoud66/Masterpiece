<?php

namespace App\Support;

// Rules the shop uses in more than one form, written once.
class JordanRules
{
    // A Jordanian mobile number: 077, 078 or 079 and seven more digits.
    public const PHONE = 'regex:/^07[789]\d{7}$/';

    public static function phoneMessage(): string
    {
        return __('Enter a Jordanian mobile number like 0791234567.');
    }

    // The delivery day must fall inside the window the shop can deliver in.
    public static function deliveryWindow(): string
    {
        return 'date|after_or_equal:' . today()->addDays(config('salla.min_delivery_days'))->toDateString()
            . '|before_or_equal:' . today()->addDays(config('salla.max_delivery_days'))->toDateString();
    }
}
