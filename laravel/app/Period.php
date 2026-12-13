<?php

namespace App;

use Carbon\Carbon;

class Period
{
    public $type;   // 'week' | 'month'
    public $from;   // Carbon
    public $to;     // Carbon

    public function __construct($type, Carbon $from, Carbon $to)
    {
        $this->type = $type;
        $this->from = $from;
        $this->to   = $to;
    }

    public static function make($type, Carbon $anchor)
    {
        if ($type === 'week') {
            $from = $anchor->copy()->startOfWeek(Carbon::MONDAY);
            $to   = $from->copy()->addDays(6);
            return new self('week', $from, $to);
        }
        $from = $anchor->copy()->startOfMonth();
        $to   = $anchor->copy()->endOfMonth();
        return new self('month', $from, $to);
    }
}