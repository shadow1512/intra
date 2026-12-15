<?php

namespace App\Timetable;

use App\Users_Timetable;
use DB;

class TimetableImporter
{
    private $parser;
    private $matcher;

    public function __construct(TimetableParser $parser, TimetableMatcher $matcher)
    {
        $this->parser  = $parser;
        $this->matcher = $matcher;
    }

    /**
     * Разбирает файл и возвращает структуру для предпросмотра.
     */
    public function preview($path)
    {
        $parsed = $this->parser->parse($path);
        dd(array(
        'rows_count'     => count($parsed['rows']),
        'errors_count'   => count($parsed['errors']),
        'warnings'       => $parsed['warnings'],
        'first_row'      => count($parsed['rows']) ? $parsed['rows'][0] : null,
    ));
        // Группируем строки по ФИО (одна строка Excel = один сотрудник)
        $byFio = array();
        foreach ($parsed['rows'] as $row) {
            $key = $row['fio'];
            if (!isset($byFio[$key])) {
                $byFio[$key] = array(
                    'fio'   => $row['fio'],
                    'match' => $this->matcher->match($row['fio']),
                    'days'  => array(),
                );
            }
            $byFio[$key]['days'][$row['date']] = $row['code'];
        }

        // Считаем сводку
        $summary = array('found' => 0, 'ambiguous' => 0, 'not_found' => 0);
        foreach ($byFio as $item) {
            $summary[$item['match']['status']]++;
        }

        return array(
            'meta'     => $parsed['meta'],
            'employees'=> array_values($byFio),
            'errors'   => $parsed['errors'],
            'warnings' => $parsed['warnings'],
            'summary'  => $summary,
        );
    }

    /**
     * Записывает данные в users_timetable.
     *
     * @param array $employees  из preview()['employees']
     * @param array $resolutions  map: fio => user_id (ручное разрешение коллизий)
     * @return array{inserted:int, updated:int, skipped:int}
     */
    public function commit(array $employees, array $resolutions)
    {
        $inserted = 0;
        $updated  = 0;
        $skipped  = 0;

        DB::transaction(function () use ($employees, $resolutions, &$inserted, &$updated, &$skipped) {
            foreach ($employees as $emp) {
                $fio = $emp['fio'];

                // Определяем user_id: из resolutions или из match
                $userId = null;
                if (isset($resolutions[$fio]) && $resolutions[$fio]) {
                    $userId = (int) $resolutions[$fio];
                } elseif ($emp['match']['status'] === 'found') {
                    $userId = (int) $emp['match']['user_id'];
                }

                if (!$userId) {
                    $skipped++;
                    continue;
                }

                foreach ($emp['days'] as $date => $code) {
                    $presence = Users_Timetable::presenceForCode($code);
                    if ($presence === null) {
                        $skipped++;
                        continue;
                    }

                    $exists = Users_Timetable::where('user_id', $userId)
                        ->where('date_record', $date)
                        ->first();

                    if ($exists) {
                        $exists->type_presence = $presence;
                        $exists->updated_at    = date('Y-m-d H:i:s');
                        $exists->save();
                        $updated++;
                    } else {
                        $row = new Users_Timetable();
                        $row->user_id       = $userId;
                        $row->date_record   = $date;
                        $row->type_presence = $presence;
                        $row->save();
                        $inserted++;
                    }
                }
            }
        });

        return array('inserted' => $inserted, 'updated' => $updated, 'skipped' => $skipped);
    }
}