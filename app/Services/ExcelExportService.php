<?php

namespace App\Services;

use App\Models\DailyReport;
use App\Models\MasterPersonnel;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ExcelExportService
{
    public function generateMonthlyReport(int $year, int $month, ?string $supervisor = null): array
    {
        return $this->generateReport($year, $month, null, $supervisor);
    }

    public function generateDailyReport(string $reportDate, ?string $supervisor = null): array
    {
        return $this->generateReport(null, null, $reportDate, $supervisor);
    }

    public function generateReport(?int $year = null, ?int $month = null, ?string $reportDate = null, ?string $supervisor = null): array
    {
        $query = DailyReport::where('status', 'approved');

        if ($reportDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportDate)) {
            $targetDate = Carbon::createFromFormat('Y-m-d', $reportDate)->startOfDay();
            $query->whereDate('report_date', $targetDate->toDateString());
            $sheetTitle = $targetDate->format('d M');
            $baseName   = "Daily report Supervisor {$targetDate->format('d F Y')}";
        } else {
            $startDate  = Carbon::create($year ?? now()->year, $month ?? now()->month, 1)->startOfMonth();
            $endDate    = $startDate->copy()->endOfMonth();
            $query->whereBetween('report_date', [$startDate->toDateString(), $endDate->toDateString()]);
            $sheetTitle = $startDate->format('M');
            $baseName   = "Daily report Supervisor {$startDate->format('F')} {$startDate->year}";
        }

        if ($supervisor !== null && trim($supervisor) !== '') {
            $query->where('supervisor', trim($supervisor));
        }

        $reports = $query->orderBy('report_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $spreadsheet = new Spreadsheet();

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetTitle);

        $sheet->setCellValue('A1', 'DAILY REPORT SUPERVISOR RWWD');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['name' => 'Aptos', 'size' => 14, 'bold' => true, 'color' => ['rgb' => '000000']],
        ]);

        $headers = [
            'A' => ['label' => 'Date mm/dd/yyyy', 'width' => 18],
            'B' => ['label' => 'Supervisor', 'width' => 30],
            'C' => ['label' => 'Foreman', 'width' => 28],
            'D' => ['label' => 'SAP', 'width' => 18],
            'E' => ['label' => 'Lokasi kerja', 'width' => 45],
            'F' => ['label' => 'Job Description', 'width' => 50],
            'G' => ['label' => 'Operator', 'width' => 30],
            'H' => ['label' => 'Equipment', 'width' => 45],
            'I' => ['label' => 'No Equipment', 'width' => 18],
            'J' => ['label' => 'Progress Productivity', 'width' => 20],
            'K' => ['label' => 'Working (GPS)', 'width' => 15],
            'L' => ['label' => 'Working', 'width' => 12],
            'M' => ['label' => 'Work CCMS', 'width' => 13],
            'N' => ['label' => 'Stand By', 'width' => 12],
            'O' => ['label' => 'Non Billable', 'width' => 14],
            'P' => ['label' => 'Keterangan', 'width' => 60],
        ];

        foreach ($headers as $col => $meta) {
            $sheet->setCellValue("{$col}3", $meta['label']);
            $sheet->getColumnDimension($col)->setWidth($meta['width']);
        }

        $sheet->getStyle('A3:P3')->applyFromArray([
            'font' => ['name' => 'Aptos', 'size' => 11, 'bold' => true, 'color' => ['rgb' => '000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '92D050']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(28);

        $rowNum = 4;
        foreach ($reports as $rep) {
            if ($rep->report_date) {
                $sheet->setCellValue("A{$rowNum}", ExcelDate::PHPToExcel($rep->report_date->startOfDay()));
                $sheet->getStyle("A{$rowNum}")->getNumberFormat()->setFormatCode('mm/dd/yyyy');
            }

            $isSpare = strtoupper(trim((string) $rep->supervisor)) === 'OPERATOR SPARE';

            $sheet->setCellValue("B{$rowNum}", $rep->supervisor);
            $sheet->setCellValue("C{$rowNum}", $rep->foreman);

            $sapVal = trim((string) $rep->sap_no);
            if ($sapVal !== '') {
                $sheet->setCellValueExplicit("D{$rowNum}", $sapVal, DataType::TYPE_STRING);
            } else {
                $sheet->setCellValue("D{$rowNum}", null);
            }

            $sheet->setCellValue("E{$rowNum}", $rep->lokasi_kerja);
            $sheet->setCellValue("F{$rowNum}", $rep->job_description);
            $sheet->setCellValue("G{$rowNum}", $rep->operator);
            $sheet->setCellValue("H{$rowNum}", $rep->equipment);
            $sheet->setCellValue("I{$rowNum}", $rep->no_equipment);

            $prog = trim((string) $rep->progress_productivity);
            if ($isSpare && $prog === '') {
                $sheet->setCellValue("J{$rowNum}", null);
            } elseif ($prog !== '' && is_numeric($prog)) {
                $numProg = (float) $prog;
                if ($numProg > 1.0 && $numProg <= 100.0) {
                    $numProg = $numProg / 100.0;
                }
                $sheet->setCellValue("J{$rowNum}", $numProg);
                $sheet->getStyle("J{$rowNum}")->getNumberFormat()->setFormatCode('0%');
            } else {
                $sheet->setCellValue("J{$rowNum}", $prog !== '' ? $prog : '-');
            }

            $this->setHourCell($sheet, "K{$rowNum}", $rep->working_gps, true);
            $this->setHourCell($sheet, "L{$rowNum}", $rep->working, $isSpare);
            $this->setHourCell($sheet, "M{$rowNum}", $rep->work_ccms, true);
            $this->setHourCell($sheet, "N{$rowNum}", $rep->stand_by, $isSpare);
            $this->setHourCell($sheet, "O{$rowNum}", $rep->non_billable, $isSpare);

            $sheet->setCellValue("P{$rowNum}", $rep->keterangan);

            $rowNum++;
        }

        $lastRow = max(4, $rowNum - 1);
        $sheet->getStyle("A4:P{$lastRow}")->applyFromArray([
            'font' => ['name' => 'Aptos', 'size' => 11],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9D9D9']],
            ],
        ]);
        $sheet->getStyle("A4:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("I4:O{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->freezePane('A4');
        $sheet->setAutoFilter("A3:P{$lastRow}");

        $listSheet = $spreadsheet->createSheet();
        $listSheet->setTitle('LIST');

        $listSheet->setCellValue('A3', 'BADGE');
        $listSheet->setCellValue('B3', 'EMP NAME');
        $listSheet->setCellValue('C3', 'JOB TITLE');
        $listSheet->getColumnDimension('A')->setWidth(15);
        $listSheet->getColumnDimension('B')->setWidth(35);
        $listSheet->getColumnDimension('C')->setWidth(35);

        $listSheet->getStyle('A3:C3')->applyFromArray([
            'font' => ['name' => 'Aptos', 'size' => 11, 'bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '92D050']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $operators = MasterPersonnel::where('role', 'operator')->orderBy('full_name')->get();
        $lRow = 4;
        foreach ($operators as $op) {
            $listSheet->setCellValue("A{$lRow}", $op->badge_no);
            $listSheet->setCellValue("B{$lRow}", $op->full_name);
            $listSheet->setCellValue("C{$lRow}", $op->job_title);
            $lRow++;
        }

        $spreadsheet->setActiveSheetIndex(0);

        $fileName = "{$baseName}.xlsx";
        $tempDir  = storage_path('app');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }
        $tempPath = $tempDir . '/' . uniqid('export_', true) . '.xlsx';

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return [
            'path' => $tempPath,
            'filename' => $fileName,
        ];
    }

    protected function setHourCell($sheet, string $coord, $value, bool $allowBlank): void
    {
        $val = trim((string) $value);
        if ($val === '' || $val === '-') {
            $sheet->setCellValue($coord, $allowBlank ? null : '-');
            return;
        }
        if (is_numeric($val)) {
            $sheet->setCellValue($coord, (float) $val);
            return;
        }
        $sheet->setCellValue($coord, $val);
    }
}
