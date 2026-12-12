<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A date the customer wants to remember (mum's birthday, an anniversary...).
 * It repeats every year; we email a reminder `remind_days` before it.
 */
class Occasion extends Model
{
    public const TYPES = ['birthday', 'anniversary', 'graduation', 'other'];

    protected $fillable = ['user_id', 'person_name', 'relation', 'type', 'month', 'day', 'note', 'remind_days', 'last_reminded_on'];

    protected $casts = [
        'month' => 'integer',
        'day' => 'integer',
        'remind_days' => 'integer',
        'last_reminded_on' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** The next time this date comes (this year, or next year if it has passed). 29 Feb falls on 28 Feb in short years. */
    public function nextDate(?Carbon $from = null): Carbon
    {
        $from = ($from ?? today())->copy()->startOfDay();
        $make = function (int $year) {
            $day = min($this->day, Carbon::create($year, $this->month, 1)->daysInMonth);

            return Carbon::create($year, $this->month, $day)->startOfDay();
        };

        $date = $make($from->year);

        return $date->lt($from) ? $make($from->year + 1) : $date;
    }

    public function daysLeft(): int
    {
        return (int) today()->diffInDays($this->nextDate(), false);
    }
}
