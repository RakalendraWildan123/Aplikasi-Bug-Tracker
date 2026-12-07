<?php

namespace App\Services;

use App\Models\AppEvaluation;
use App\Models\Bug;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportExcelExportService
{
    /**
     * Bangun workbook Excel (.xlsx) laporan periodik lengkap dengan 4 sheet terstruktur.
     *
     * @param  Collection<int, Project>  $projects
     * @param  Collection<int, Task>  $tasks
     * @param  Collection<int, Bug>  $bugs
     * @param  Collection<int, AppEvaluation>  $evaluations
     */
    public function buildWorkbook(
        Collection $projects,
        Collection $tasks,
        Collection $bugs,
        Collection $evaluations,
        string $periodLabel,
        ?User $printedBy = null,
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator($printedBy?->name ?? config('app.name', 'Aplikasi Bug Tracker'))
            ->setTitle('Laporan Kinerja IT Developer & Monitoring Sistem')
            ->setSubject('Laporan Periodik')
            ->setDescription('Diekspor otomatis dari sistem monitoring IT Developer & Bug Tracker.');

        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        $printedAt = now('Asia/Jakarta')->isoFormat('D MMMM Y, HH:mm') . ' WIB';
        $printedByName = $printedBy?->name ?? 'Sistem';

        $sheet1 = $spreadsheet->getActiveSheet();
        $this->buildExecutiveSummarySheet($sheet1, $projects, $tasks, $bugs, $periodLabel, $printedAt, $printedByName);

        $sheet2 = $spreadsheet->createSheet();
        $this->buildTasksSheet($sheet2, $tasks, $periodLabel, $printedAt);

        $sheet3 = $spreadsheet->createSheet();
        $this->buildBugsSheet($sheet3, $projects, $bugs, $periodLabel, $printedAt);

        $sheet4 = $spreadsheet->createSheet();
        $this->buildEvaluationsSheet($sheet4, $evaluations, $periodLabel, $printedAt);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Tulis workbook ke output stream PHP.
     */
    public function writeToOutput(Spreadsheet $spreadsheet): void
    {
        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(true);
        $writer->save('php://output');
    }

    private function buildExecutiveSummarySheet(
        Worksheet $sheet,
        Collection $projects,
        Collection $tasks,
        Collection $bugs,
        string $periodLabel,
        string $printedAt,
        string $printedByName,
    ): void {
        $sheet->setTitle('Ringkasan Eksekutif');
        $sheet->getTabColor()->setRGB('4F46E5');

        $this->applyBannerHeader(
            $sheet,
            'J',
            'LAPORAN KINERJA IT DEVELOPER & MONITORING SISTEM',
            "Periode: {$periodLabel}   |   Dicetak: {$printedAt}   |   Oleh: {$printedByName}"
        );

        // KPI Cards (Rows 4-5)
        $totalTasks = $tasks->count();
        $doneTasks = $tasks->where('status', 'done')->count();
        $outstandingTasks = max(0, $totalTasks - $doneTasks);
        $totalBugs = $bugs->count();
        $resolvedBugs = $bugs->whereIn('status', ['resolved', 'closed'])->count();

        $kpis = [
            ['A', 'B', 'TOTAL TASK', $totalTasks, '0F172A'],
            ['C', 'E', 'TASK SELESAI', $doneTasks, '059669'],
            ['F', 'H', 'TASK OUTSTANDING', $outstandingTasks, 'E11D48'],
            ['I', 'J', 'BUG SOLVED / MASUK', "{$resolvedBugs} / {$totalBugs}", '4F46E5'],
        ];

        $sheet->getRowDimension(3)->setRowHeight(8);
        $sheet->getRowDimension(4)->setRowHeight(18);
        $sheet->getRowDimension(5)->setRowHeight(26);
        $sheet->getRowDimension(6)->setRowHeight(10);

        foreach ($kpis as [$startCol, $endCol, $label, $value, $accentHex]) {
            $sheet->mergeCells("{$startCol}4:{$endCol}4");
            $sheet->mergeCells("{$startCol}5:{$endCol}5");
            $sheet->setCellValue("{$startCol}4", $label);
            $sheet->setCellValue("{$startCol}5", $value);

            $sheet->getStyle("{$startCol}4:{$endCol}4")->applyFromArray([
                'font' => ['bold' => true, 'size' => 8.5, 'color' => ['rgb' => '64748B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $accentHex]],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
            ]);

            $sheet->getStyle("{$startCol}5:{$endCol}5")->applyFromArray([
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => $accentHex]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
            ]);
        }

        // Section 1: Rekapitulasi Proyek
        $sheet->setCellValue('A7', '1. REKAPITULASI KINERJA PER PROYEK');
        $sheet->mergeCells('A7:J7');
        $sheet->getRowDimension(7)->setRowHeight(22);
        $sheet->getStyle('A7:J7')->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $headers = [
            'Kode', 'Nama Proyek', 'Status', 'Total Tugas', 'Tugas Selesai',
            '% Tugas', 'Total Bug', 'Bug Open', 'Bug Resolved', '% Resolusi Bug',
        ];
        $headerRow = 8;
        $this->writeTableHeader($sheet, $headers, $headerRow);

        $row = $headerRow + 1;
        $firstProjectRow = $row;

        foreach ($projects as $idx => $proj) {
            $pTasks = $tasks->where('project_id', $proj->id);
            $pDone = $pTasks->where('status', 'done')->count();
            $pBugs = $bugs->where('project_id', $proj->id);
            $pOpen = $pBugs->whereIn('status', ['open', 'reopened', 'in_progress'])->count();
            $pResolved = $pBugs->whereIn('status', ['resolved', 'closed'])->count();

            $sheet->fromArray([
                $proj->code,
                $proj->name,
                strtoupper($proj->status),
                $pTasks->count(),
                $pDone,
                "=IF(D{$row}>0,E{$row}/D{$row},0)",
                $pBugs->count(),
                $pOpen,
                $pResolved,
                "=IF(G{$row}>0,I{$row}/G{$row},0)",
            ], null, "A{$row}");

            $this->styleDataRow($sheet, "A{$row}:J{$row}", $idx % 2 === 1);
            $sheet->getStyle("D{$row}:J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE);
            $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE);
            $this->applyStatusBadge($sheet, "C{$row}", $proj->status);
            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        $lastProjectRow = max($firstProjectRow, $row - 1);
        if ($projects->isNotEmpty()) {
            $sheet->mergeCells("A{$row}:C{$row}");
            $sheet->setCellValue("A{$row}", 'TOTAL KESELURUHAN');
            $sheet->setCellValue("D{$row}", "=SUM(D{$firstProjectRow}:D{$lastProjectRow})");
            $sheet->setCellValue("E{$row}", "=SUM(E{$firstProjectRow}:E{$lastProjectRow})");
            $sheet->setCellValue("F{$row}", "=IF(D{$row}>0,E{$row}/D{$row},0)");
            $sheet->setCellValue("G{$row}", "=SUM(G{$firstProjectRow}:G{$lastProjectRow})");
            $sheet->setCellValue("H{$row}", "=SUM(H{$firstProjectRow}:H{$lastProjectRow})");
            $sheet->setCellValue("I{$row}", "=SUM(I{$firstProjectRow}:I{$lastProjectRow})");
            $sheet->setCellValue("J{$row}", "=IF(G{$row}>0,I{$row}/G{$row},0)");

            $sheet->getStyle("A{$row}:J{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '0F172A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle("D{$row}:J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE);
            $sheet->getStyle("J{$row}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE);
            $sheet->getRowDimension($row)->setRowHeight(22);
            $row += 2;
        }

        // Section 2: Ringkasan Per Developer (PIC)
        $sheet->setCellValue("A{$row}", '2. REKAPITULASI BEBAN & KINERJA PER DEVELOPER (PIC)');
        $sheet->mergeCells("A{$row}:G{$row}");
        $sheet->getRowDimension($row)->setRowHeight(22);
        $sheet->getStyle("A{$row}:G{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $row++;

        $devHeaders = ['Nama Developer (PIC)', 'Total Tugas', 'Tugas Selesai', 'Outstanding', '% Tugas', 'Bug Ditangani', 'Bug Resolved'];
        $this->writeTableHeader($sheet, $devHeaders, $row);
        $row++;

        $devStats = $this->buildDeveloperStats($tasks, $bugs);
        $firstDevRow = $row;
        foreach ($devStats as $dIdx => $stat) {
            $sheet->fromArray([
                $stat['name'],
                $stat['tasks_total'],
                $stat['tasks_done'],
                "=B{$row}-C{$row}",
                "=IF(B{$row}>0,C{$row}/B{$row},0)",
                $stat['bugs_total'],
                $stat['bugs_resolved'],
            ], null, "A{$row}");

            $this->styleDataRow($sheet, "A{$row}:G{$row}", $dIdx % 2 === 1);
            $sheet->getStyle("B{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE);
            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        if ($devStats->isEmpty()) {
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'Belum ada aktivitas tugas atau bug pada periode ini.');
            $this->styleDataRow($sheet, "A{$row}:G{$row}", false);
        }

        $widths = ['A' => 14, 'B' => 30, 'C' => 15, 'D' => 13, 'E' => 14, 'F' => 12, 'G' => 13, 'H' => 12, 'I' => 14, 'J' => 15];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A9');
        $this->configurePrintPage($sheet);
    }

    private function buildTasksSheet(Worksheet $sheet, Collection $tasks, string $periodLabel, string $printedAt): void
    {
        $sheet->setTitle('Rekapitulasi Task');
        $sheet->getTabColor()->setRGB('059669');

        $this->applyBannerHeader(
            $sheet,
            'G',
            'REKAPITULASI TASK DEVELOPER',
            "Periode: {$periodLabel}   |   Total Tugas: {$tasks->count()}   |   Dicetak: {$printedAt}"
        );

        $sheet->getRowDimension(3)->setRowHeight(8);
        $headerRow = 4;
        $this->writeTableHeader($sheet, ['No', 'Project & Modul', 'Judul Task', 'Tipe', 'PIC', 'Target', 'Status'], $headerRow);

        $row = $headerRow + 1;
        foreach ($tasks as $idx => $task) {
            $projectModule = $task->project ? "[{$task->project->code}] {$task->project->name}" : '-';
            if ($task->module) {
                $projectModule .= ' - ' . $task->module->name;
            }

            $targetStr = $task->target_date ? $task->target_date->format('Y-m-d') : '-';
            if ($task->status !== 'done' && $task->target_date && $task->target_date->isPast()) {
                $targetStr .= ' (Terlambat)';
            }

            $sheet->fromArray([
                $idx + 1,
                $projectModule,
                $task->title,
                strtoupper($task->task_type),
                $task->assignee?->name ?? 'Belum Ditugaskan',
                $targetStr,
                strtoupper(str_replace('_', ' ', $task->status)),
            ], null, "A{$row}");

            $this->styleDataRow($sheet, "A{$row}:G{$row}", $idx % 2 === 1);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $this->applyStatusBadge($sheet, "G{$row}", $task->status);
            $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight([$projectModule, $task->title], [30, 42]));
            $row++;
        }

        if ($tasks->isEmpty()) {
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada data tugas pada periode ini.');
            $this->styleDataRow($sheet, "A{$row}:G{$row}", false);
            $row++;
        }

        $sheet->setAutoFilter("A{$headerRow}:G" . max($headerRow, $row - 1));
        $widths = ['A' => 6, 'B' => 32, 'C' => 44, 'D' => 15, 'E' => 22, 'F' => 18, 'G' => 16];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A5');
        $this->configurePrintPage($sheet);
    }

    private function buildBugsSheet(Worksheet $sheet, Collection $projects, Collection $bugs, string $periodLabel, string $printedAt): void
    {
        $sheet->setTitle('Bug & Solusi per Proyek');
        $sheet->getTabColor()->setRGB('E11D48');

        $this->applyBannerHeader(
            $sheet,
            'I',
            'REKAPITULASI TEMUAN BUG & SOLUSI PER PROYEK',
            "Periode: {$periodLabel}   |   Total Bug: {$bugs->count()}   |   Dicetak: {$printedAt}"
        );

        $sheet->getRowDimension(3)->setRowHeight(8);
        $headerRow = 4;
        $this->writeTableHeader($sheet, [
            'No', 'Tgl Lapor', 'Judul Bug', 'Modul', 'Keparahan', 'Status',
            'PIC Penanganan', 'Root Cause (Akar Masalah)', 'Solusi Perbaikan',
        ], $headerRow);

        $row = $headerRow + 1;
        $hasGroupedBugs = false;

        foreach ($projects as $proj) {
            $pBugs = $bugs->where('project_id', $proj->id)->values();
            if ($pBugs->isEmpty()) {
                continue;
            }
            $hasGroupedBugs = true;
            $pOpen = $pBugs->whereIn('status', ['open', 'reopened', 'in_progress'])->count();
            $pResolved = $pBugs->whereIn('status', ['resolved', 'closed'])->count();

            $groupTitle = sprintf(
                '[%s] %s — Jumlah Bug: %d (Resolved: %d, Open/Proses: %d)',
                $proj->code,
                $proj->name,
                $pBugs->count(),
                $pResolved,
                $pOpen
            );

            $sheet->mergeCells("A{$row}:I{$row}");
            $sheet->setCellValue("A{$row}", $groupTitle);
            $sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '1E293B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(22);
            $row++;

            foreach ($pBugs as $idx => $b) {
                $bDate = $b->reported_date ?? $b->created_at;
                $rootCause = $b->root_cause ?: 'Belum diidentifikasi';
                $solution = $b->solution_notes ?: 'Belum ada solusi';

                $sheet->fromArray([
                    $idx + 1,
                    $bDate ? $bDate->format('Y-m-d') : '-',
                    $b->title,
                    $b->module?->name ?? '-',
                    strtoupper($b->severity),
                    strtoupper(str_replace('_', ' ', $b->status)),
                    $b->assignee?->name ?? 'Belum Ditugaskan',
                    $rootCause,
                    $solution,
                ], null, "A{$row}");

                $this->styleDataRow($sheet, "A{$row}:I{$row}", $idx % 2 === 1);
                $sheet->getStyle("A{$row}:B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $this->applyStatusBadge($sheet, "E{$row}", $b->severity);
                $this->applyStatusBadge($sheet, "F{$row}", $b->status);
                $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight([$b->title, $rootCause, $solution], [30, 38, 38]));
                $row++;
            }
        }

        if (! $hasGroupedBugs) {
            $sheet->mergeCells("A{$row}:I{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada data temuan bug pada periode ini.');
            $this->styleDataRow($sheet, "A{$row}:I{$row}", false);
        }

        $widths = ['A' => 6, 'B' => 13, 'C' => 32, 'D' => 20, 'E' => 13, 'F' => 14, 'G' => 20, 'H' => 40, 'I' => 40];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A5');
        $this->configurePrintPage($sheet);
    }

    private function buildEvaluationsSheet(Worksheet $sheet, Collection $evaluations, string $periodLabel, string $printedAt): void
    {
        $sheet->setTitle('Evaluasi & Tindak Lanjut');
        $sheet->getTabColor()->setRGB('D97706');

        $this->applyBannerHeader(
            $sheet,
            'F',
            'EVALUASI APLIKASI & RENCANA TINDAK LANJUT',
            "Periode: {$periodLabel}   |   Total Evaluasi: {$evaluations->count()}   |   Dicetak: {$printedAt}"
        );

        $sheet->getRowDimension(3)->setRowHeight(8);
        $headerRow = 4;
        $this->writeTableHeader($sheet, ['Periode', 'Proyek', 'Tanggal Evaluasi', 'Kendala Operasional', 'Umpan Balik & Kinerja', 'Tindak Lanjut Aktif'], $headerRow);

        $row = $headerRow + 1;
        foreach ($evaluations as $idx => $eval) {
            $activePlans = $eval->actionItems
                ->where('status', '!=', 'completed')
                ->pluck('action_plan')
                ->map(fn ($p, $i) => ($i + 1) . '. ' . $p)
                ->implode("\n");

            $projectLabel = $eval->project ? "[{$eval->project->code}] {$eval->project->name}" : '-';
            $issues = $eval->operational_issues ?: 'Tidak ada kendala operasional.';
            $feedback = $eval->user_feedback ?: '-';
            $plansText = $activePlans !== '' ? $activePlans : 'Tidak ada tindak lanjut aktif.';

            $sheet->fromArray([
                $eval->period_review,
                $projectLabel,
                $eval->evaluation_date ? $eval->evaluation_date->format('Y-m-d') : '-',
                $issues,
                $feedback,
                $plansText,
            ], null, "A{$row}");

            $this->styleDataRow($sheet, "A{$row}:F{$row}", $idx % 2 === 1);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight([$issues, $feedback, $plansText], [38, 38, 42]));
            $row++;
        }

        if ($evaluations->isEmpty()) {
            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValue("A{$row}", 'Belum ada data evaluasi aplikasi pada periode ini.');
            $this->styleDataRow($sheet, "A{$row}:F{$row}", false);
        }

        $widths = ['A' => 14, 'B' => 28, 'C' => 16, 'D' => 40, 'E' => 40, 'F' => 44];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A5');
        $this->configurePrintPage($sheet);
    }

    private function applyBannerHeader(Worksheet $sheet, string $lastCol, string $title, string $subtitle): void
    {
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A1', $title);
        $sheet->setCellValue('A2', $subtitle);

        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(18);

        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $sheet->getStyle("A2:{$lastCol}2")->applyFromArray([
            'font' => ['size' => 9.5, 'color' => ['rgb' => 'CBD5E1']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
    }

    /**
     * @param  list<string>  $headers
     */
    private function writeTableHeader(Worksheet $sheet, array $headers, int $row): void
    {
        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->fromArray($headers, null, "A{$row}");
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '334155']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E293B']]],
        ]);
    }

    private function styleDataRow(Worksheet $sheet, string $range, bool $isAlt): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['size' => 9.5, 'color' => ['rgb' => '0F172A']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $isAlt ? 'F8FAFC' : 'FFFFFF'],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
    }

    private function applyStatusBadge(Worksheet $sheet, string $cell, string $status): void
    {
        [$bg, $fg] = match (strtolower($status)) {
            'done', 'resolved', 'closed', 'active' => ['DCFCE7', '166534'],
            'in_progress' => ['DBEAFE', '1E40AF'],
            'review', 'reopened', 'maintenance', 'medium', 'high' => ['FEF3C7', '92400E'],
            'open', 'critical' => ['FEE2E2', '991B1B'],
            default => ['F1F5F9', '475569'],
        };

        $sheet->getStyle($cell)->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => $fg]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    /**
     * @param  list<string>  $texts
     * @param  list<int>  $colChars
     */
    private function estimateRowHeight(array $texts, array $colChars): float
    {
        $maxLines = 1;
        foreach ($texts as $i => $text) {
            $width = max(12, $colChars[$i] ?? 30);
            $lines = 0;
            foreach (explode("\n", $text) as $paragraph) {
                $lines += max(1, (int) ceil(mb_strlen($paragraph) / $width));
            }
            $maxLines = max($maxLines, $lines);
        }

        return max(20, min(140, $maxLines * 14 + 6));
    }

    /**
     * @return Collection<int, array<string, int|string>>
     */
    private function buildDeveloperStats(Collection $tasks, Collection $bugs): Collection
    {
        $byName = [];

        foreach ($tasks as $task) {
            $name = $task->assignee?->name ?? 'Belum Ditugaskan';
            $byName[$name] ??= ['name' => $name, 'tasks_total' => 0, 'tasks_done' => 0, 'bugs_total' => 0, 'bugs_resolved' => 0];
            $byName[$name]['tasks_total']++;
            if ($task->status === 'done') {
                $byName[$name]['tasks_done']++;
            }
        }

        foreach ($bugs as $bug) {
            $name = $bug->assignee?->name ?? 'Belum Ditugaskan';
            $byName[$name] ??= ['name' => $name, 'tasks_total' => 0, 'tasks_done' => 0, 'bugs_total' => 0, 'bugs_resolved' => 0];
            $byName[$name]['bugs_total']++;
            if (in_array($bug->status, ['resolved', 'closed'], true)) {
                $byName[$name]['bugs_resolved']++;
            }
        }

        return collect($byName)->sortByDesc('tasks_total')->values();
    }

    private function configurePrintPage(Worksheet $sheet): void
    {
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
        $sheet->getPageMargins()->setTop(0.5)->setRight(0.4)->setLeft(0.4)->setBottom(0.5);
        $sheet->getHeaderFooter()->setOddFooter('&L&8Laporan Periodik IT Developer&R&8Halaman &P dari &N');
    }
}
