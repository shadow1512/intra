<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Users_Timetable extends Model
{
    //
    protected $table = 'users_timetable';
    
    // Коды статусов — ровно те, что ждёт STATUS_META в calendar-unit.js.
    // Соответствие int -> code. ЗНАЧЕНИЯ int НУЖНО ПОДТВЕРДИТЬ:
    // в БД таблица пустая, в коде констант нет. Ниже — наиболее вероятный
    // вариант по порядку из STATUS_META. Если в вашей 1С/импорте коды
    // другие — поправьте ТОЛЬКО этот массив, больше нигде числа не фигурируют.
    const PRESENCE_IN            = 1;
    const PRESENCE_OUT           = 2;
    const PRESENCE_HOMEWORK      = 3;
    const PRESENCE_HOSPITAL      = 4;
    const PRESENCE_BUSINESS_TRIP = 5;
    const PRESENCE_SOCIAL_DAY    = 6;
    const PRESENCE_VACATION      = 7;
    const PRESENCE_WEEKEND       = 8;
    
    // int -> строковый код (для отдачи в JS)
    public static function codeForPresence($presence)
    {
        static $map = array(
            self::PRESENCE_IN            => 'in',
            self::PRESENCE_OUT           => 'out',
            self::PRESENCE_HOMEWORK      => 'homework',
            self::PRESENCE_HOSPITAL      => 'hospital',
            self::PRESENCE_BUSINESS_TRIP => 'business-trip',
            self::PRESENCE_SOCIAL_DAY    => 'social-day',
            self::PRESENCE_VACATION      => 'vacation',
            self::PRESENCE_WEEKEND       => 'weekend',
        );
        $presence = (int) $presence;
        return isset($map[$presence]) ? $map[$presence] : null;
    }
}
