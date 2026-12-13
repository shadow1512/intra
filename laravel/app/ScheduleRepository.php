<?php

namespace App;

use Carbon\Carbon;

class ScheduleRepository
{
    /**
     * @return ScheduleMap
     */
    public static function mapForUser($userId, Carbon $from, Carbon $to)
    {
        $rows = Users_Timetable::where('user_id', $userId)
            ->whereBetween('date_record', array(
                $from->toDateString(),
                $to->toDateString(),
            ))
            ->get(array('date_record', 'type_presence'));

        return ScheduleMap::fromRows($rows);
    }
}