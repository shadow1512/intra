<?php

namespace App;

/**
 * Карта "Y-m-d" => "status". Ровно то, что уходит в data-schedule
 * и в ответ /api/schedule. Пустая карта сериализуется в {} (а не []),
 * чтобы JS получил объект и Object.assign сработал как ожидается.
 */
class ScheduleMap implements \JsonSerializable
{
    private $map = array();

    public static function fromRows($rows)
    {
        $self = new self();
        foreach ($rows as $r) {
            $date = $r->date_record instanceof \DateTimeInterface
                ? $r->date_record->format('Y-m-d')
                : substr((string) $r->date_record, 0, 10);

            $code = Users_Timetable::codeForPresence($r->type_presence);
            if ($code !== null) {
                $self->map[$date] = $code;
            }
        }
        return $self;
    }

    public function toArray()
    {
        return $this->map;
    }

    public function jsonSerialize()
    {
        return (object) $this->map; // {} при пустой карте
    }
}
