<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class GenerateTimetableTemplate extends Command
{
    protected $signature = 'timetable:template
                            {--type=week : week|month}
                            {--start= : Дата начала периода (YYYY-MM-DD)}
                            {--dep= : Название подразделения}
                            {--out= : Путь для сохранения (по умолчанию storage/app/public/templates/)}';

    protected $description = 'Генерирует эталонный Excel-шаблон графика работы';

    public function handle()
    {
        $type  = $this->option('type');
        $start = $this->option('start') ?: date('Y-m-d');
        $dep   = $this->option('dep') ?: 'Подразделение';
        $out   = $this->option('out') ?: storage_path('app/public/templates');

        if (!in_array($type, array('week', 'month'), true)) {
            $this->error('Параметр --type должен быть week или month');
            return 1;
        }

        if (!is_dir($out)) {
            mkdir($out, 0775, true);
        }

        $startDate = new \DateTime($start);
        $days = ($type === 'month')
            ? (int) $startDate->format('t')
            : 7;

        if ($type === 'month') {
            $startDate->setDate(
                (int) $startDate->format('Y'),
                (int) $startDate->format('n'),
                1
            );
        }

        $endDate = clone $startDate;
        $endDate->modify('+' . ($days - 1) . ' days');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('График');

        // --- Шапка (метаданные) ---
        $sheet->setCellValue('A1', 'График работы');
        $sheet->setCellValue('B1', 'Подразделение: ' . $dep);
        $sheet->setCellValue('C1', 'Период: ' . $startDate->format('d.m.Y') . ' — ' . $endDate->format('d.m.Y'));
        $sheet->setCellValue('D1', 'Заполнил: ');
        $sheet->setCellValue('E1', 'Дата заполнения: ' . date('d.m.Y'));

        $sheet->getStyle('A1:E1')->getFont()->setBold(true);

        // --- Заголовки столбцов (строка 2) ---
        $sheet->setCellValue('A2', 'ФИО');
        $sheet->getStyle('A2')->getFont()->setBold(true);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $col = 'B';
        for ($i = 0; $i < $days; $i++) {
            $d = clone $startDate;
            $d->modify("+{$i} days");
            $sheet->setCellValue($col . '2', $d->format('d.m'));
            $sheet->getStyle($col . '2')->getFont()->setBold(true);
            $sheet->getStyle($col . '2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $col++;
        }

        // --- Пример строки данных (строка 3) ---
        $sheet->setCellValue('A3', 'Иванов Иван Иванович');
        $col = 'B';
        for ($i = 0; $i < $days; $i++) {
            $d = clone $startDate;
            $d->modify("+{$i} days");
            $isWeekend = in_array((int) $d->format('N'), array(6, 7));
            $sheet->setCellValue($col . '3', $isWeekend ? 'weekend' : 'in');
            $col++;
        }

        // --- Легенда (внизу) ---
        $legendRow = 5;
        $legend = array(
            'in'            => 'в офисе',
            'out'           => 'не в офисе',
            'homework'      => 'удалённо',
            'hospital'      => 'больничный',
            'business-trip' => 'командировка',
            'social-day'    => 'соцдень',
            'vacation'      => 'отпуск',
            'weekend'       => 'выходной',
        );
        $r = $legendRow;
        $sheet->setCellValue('A' . $r, 'Обозначения:');
        $sheet->getStyle('A' . $r)->getFont()->setBold(true);
        $r++;
        foreach ($legend as $code => $label) {
            $sheet->setCellValue('A' . $r, $code);
            $sheet->setCellValue('B' . $r, $label);
            $r++;
        }

        // --- Ширины столбцов ---
        $sheet->getColumnDimension('A')->setWidth(40);
        $col = 'B';
        for ($i = 0; $i < $days; $i++) {
            $sheet->getColumnDimension($col)->setWidth(10);
            $col++;
        }

        // --- Границы для таблицы данных ---
        $lastCol = $this->columnLetter($days + 1);
        $sheet->getStyle('A2:' . $lastCol . '3')->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        // --- Сохранение ---
        $filename = 'timetable_template_' . $type . '.xlsx';
        $path = $out . '/' . $filename;

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        $this->info('Шаблон сохранён: ' . $path);
        return 0;
    }

    private function columnLetter($index)
    {
        $index = (int) $index;
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = (int) (($index - $mod) / 26);
        }
        return $letter;
    }
}