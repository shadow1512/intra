<?php

namespace App\Timetable;

use App\Users_Timetable;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class TimetableParser
{
    /** @var array Список предупреждений парсинга */
    private $warnings = array();

    /**
     * @param string $path Абсолютный путь к файлу
     * @return array {
     *     meta:   array{period_start, period_end, dep, filled_by},
     *     rows:   array<int, array{row, fio, date, code, raw_code}>,
     *     errors: array<int, array{row, message}>,
     *     warnings: array<int, string>
     * }
     */
    public function parse($path)
    {
        $this->warnings = array();
        $errors = array();
        $rows   = array();

        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getActiveSheet();

        // --- 1. Шапка (строки 1-2) ---
        $meta = $this->parseMeta($sheet);

        // --- 2. Даты из строки 2, начиная с B ---
        $dateColumns = $this->parseDateColumns($sheet, $meta);

        // --- 3. Данные, начиная с строки 3 ---
        $highestRow = $sheet->getHighestRow();
        for ($r = 3; $r <= $highestRow; $r++) {
            $fio = trim((string) $sheet->getCell('A' . $r)->getValue());
            if ($fio === '') {
                continue; // пустая строка
            }
            // Пропускаем легенду (начинается с "Обозначения:" или содержит коды)
            if ($this->isLegendRow($fio)) {
                continue;
            }

            foreach ($dateColumns as $col => $date) {
                $rawCode = trim((string) $sheet->getCell($col . $r)->getValue());
                if ($rawCode === '') {
                    continue; // пустая ячейка — пропускаем
                }
                $code = $this->normalizeCode($rawCode);
                if ($code === null) {
                    $errors[] = array(
                        'row'     => $r,
                        'col'     => $col,
                        'date'    => $date,
                        'fio'     => $fio,
                        'message' => 'Недопустимый код статуса: "' . $rawCode . '"',
                    );
                    continue;
                }
                $rows[] = array(
                    'row'      => $r,
                    'fio'      => $fio,
                    'date'     => $date,
                    'code'     => $code,
                    'raw_code' => $rawCode,
                );
            }
        }

        return array(
            'meta'     => $meta,
            'rows'     => $rows,
            'errors'   => $errors,
            'warnings' => $this->warnings,
        );
    }

    /**
     * Шапка: ищем "Период: ...", "Подразделение: ...", "Заполнил: ..."
     */
    private function parseMeta($sheet)
    {
        $meta = array(
            'period_start' => null,
            'period_end'   => null,
            'dep'          => null,
            'filled_by'    => null,
        );

        for ($r = 1; $r <= 2; $r++) {
            for ($c = 'A'; $c <= 'E'; $c++) {
                $val = trim((string) $sheet->getCell($c . $r)->getValue());
                if ($val === '') continue;

                if (preg_match('/Период:\s*(\d{2}\.\d{2}\.\d{4})\s*[—\-–]\s*(\d{2}\.\d{2}\.\d{4})/u', $val, $m)) {
                    $meta['period_start'] = $this->parseDate($m[1]);
                    $meta['period_end']   = $this->parseDate($m[2]);
                }
                if (preg_match('/Подразделение:\s*(.+)$/u', $val, $m)) {
                    $meta['dep'] = trim($m[1]);
                }
                if (preg_match('/Заполнил:\s*(.+)$/u', $val, $m)) {
                    $meta['filled_by'] = trim($m[1]);
                }
            }
        }

        if (!$meta['period_start'] || !$meta['period_end']) {
            $this->warnings[] = 'В шапке не найден период — даты будут браться из строки 2 как есть.';
        }

        return $meta;
    }

    /**
     * Даты из строки 2 (начиная с B). Формат DD.MM.
     * Год берём из meta.period_start; если его нет — текущий.
     */
    private function parseDateColumns($sheet, $meta)
    {
        $result = array();
        $highestCol = $sheet->getHighestColumn();
        
        dd(array(
        'sheetTitle'    => $sheet->getTitle(),
        'highestCol'    => $highestCol,
        'highestRow'    => $sheet->getHighestRow(),
        'sheetCount'    => $sheet->getParent()->getSheetCount(),
        'activeIndex'   => $sheet->getParent()->getActiveSheetIndex(),
        'B2'            => $sheet->getCell('B2')->getValue(),
        'AF2'           => $sheet->getCell('AF2')->getValue(),
    ));
        
        $year = $meta['period_start']
            ? (int) Carbon::createFromFormat('Y-m-d', $meta['period_start'])->format('Y')
            : (int) date('Y');

        for ($c = 'B'; $c <= $highestCol; $c++) {
            $val = trim((string) $sheet->getCell($c . '2')->getValue());
             
            if ($val === '') continue;

            // Поддерживаем DD.MM и DD.MM.YYYY
            if (preg_match('/^(\d{1,2})\.(\d{1,2})(?:\.(\d{4}))?$/', $val, $m)) {
                $day   = (int) $m[1];
                $month = (int) $m[2];
                $y     = isset($m[3]) ? (int) $m[3] : $year;
                $date  = sprintf('%04d-%02d-%02d', $y, $month, $day);
                $result[$c] = $date;
            } else {
                $this->warnings[] = 'Столбец ' . $c . ': не удалось распознать дату "' . $val . '"';
            }
        }

        return $result;
    }

    /**
     * Нормализация кода статуса.
     * Поддерживаем варианты: in, IN, "в офисе", "оф", "офис", "уд", "удаленно", ...
     */
    private function normalizeCode($raw)
    {
        $code = strtolower(trim($raw));

        // Прямое совпадение
        if (in_array($code, Users_Timetable::$codes, true)) {
            return $code;
        }

        // Синонимы (на случай, если помощник впишет по-русски)
        static $aliases = array(
            'в офисе'        => 'in',
            'офис'           => 'in',
            'оф'             => 'in',
            'не в офисе'     => 'out',
            'вне офиса'      => 'out',
            'удаленно'       => 'homework',
            'удалённо'       => 'homework',
            'удаленка'       => 'homework',
            'удалёнка'       => 'homework',
            'уд'             => 'homework',
            'д'              => 'homework',
            'дома'           => 'homework',
            'больничный'     => 'hospital',
            'б'              => 'hospital',
            'больн'          => 'hospital',
            'командировка'   => 'business-trip',
            'к'              => 'business-trip',
            'командир'       => 'business-trip',
            'соцдень'        => 'social-day',
            'сд'             => 'social-day',
            'с/д'            => 'social-day',
            'социальный день'=> 'social-day',
            'отпуск'         => 'vacation',
            'отп'            => 'vacation',
            'от'             => 'vacation',
            'выходной'       => 'weekend',
            'в'              => 'weekend',
            'вых'            => 'weekend',
        );

        if (isset($aliases[$code])) {
            return $aliases[$code];
        }

        return null;
    }

    /**
     * Строка легенды? (начинается с "Обозначения" или содержит код + расшифровку)
     */
    private function isLegendRow($fio)
    {
        $lower = mb_strtolower($fio, 'UTF-8');
        return strpos($lower, 'обозначения') === 0;
    }

    /**
     * Парсинг даты DD.MM.YYYY -> YYYY-MM-DD
     */
    private function parseDate($str)
    {
        if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $str, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }
        return null;
    }
}