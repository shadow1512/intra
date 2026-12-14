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
    
    // code -> int (для записи из Excel)
    public static function presenceForCode($code)
    {
        static $reverse = null;
        if ($reverse === null) {
            $reverse = array(
                'in'            => self::PRESENCE_IN,
                'out'           => self::PRESENCE_OUT,
                'homework'      => self::PRESENCE_HOMEWORK,
                'hospital'      => self::PRESENCE_HOSPITAL,
                'business-trip' => self::PRESENCE_BUSINESS_TRIP,
                'social-day'    => self::PRESENCE_SOCIAL_DAY,
                'vacation'      => self::PRESENCE_VACATION,
                'weekend'       => self::PRESENCE_WEEKEND,
            );
        }
        $code = strtolower(trim((string) $code));
        return isset($reverse[$code]) ? $reverse[$code] : null;
    }
    
    // Допустимые строковые коды (для валидации Excel)
    public static $codes = array(
        'in', 'out', 'homework', 'hospital',
        'business-trip', 'social-day', 'vacation', 'weekend',
    );
}
