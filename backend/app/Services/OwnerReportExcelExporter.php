<?php

namespace App\Services;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Properties;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;

class OwnerReportExcelExporter
{
    public const MIME_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    private const COLOR_BRAND_PRIMARY = '006E2F';

    private const COLOR_BRAND_DARK = '005321';

    private const COLOR_BRAND_TINT = 'F0F8F3';

    private const COLOR_ZEBRA_ROW = 'F5F8F6';

    private const COLOR_TOTAL_BG = 'E6F4EC';

    private const COLOR_BORDER = 'D6E2D9';

    private const COLOR_TEXT = '111C2D';

    private const COLOR_MUTED = '5B685D';

    private const COLOR_PENDING = 'A16207';

    private const COLOR_FAILED = 'B91C1C';

    private const CURRENCY_FORMAT = '"Rp "#,##0;-"Rp "#,##0;"Rp "0';

    private const INTEGER_FORMAT = '#,##0';

    private const PERCENT_FORMAT = '0.0%';

    /**
     * Generate binary XLSX content from OwnerAnalyticsService::reports() payload.
     */
    public function generate(array $report): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'koshandayani-report-');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk ekspor Excel.');
        }

        $xlsxPath = $tempPath.'.xlsx';
        @unlink($tempPath);

        try {
            $options = new Options();
            $options->DEFAULT_ROW_STYLE = (new Style())
                ->setFontName('Calibri')
                ->setFontSize(10)
                ->setFontColor(self::COLOR_TEXT)
                ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
            $options->setProperties(new Properties(
                title: 'Laporan Keuangan Kos Handayani',
                subject: 'Laporan Keuangan dan Operasional Pemilik',
                application: 'KosHandayani',
                creator: 'KosHandayani',
            ));

            $writer = new Writer($options);
            $writer->openToFile($xlsxPath);

            try {
                $this->writeSummarySheet($writer, $options, $report);
                $this->writeMonthlyTrendSheet($writer, $options, $report);
                $this->writeTransactionsSheet($writer, $options, $report);
                $this->writeExpensesSheet($writer, $options, $report);
            } finally {
                $writer->close();
            }

            $binary = file_get_contents($xlsxPath);
            if ($binary === false) {
                throw new RuntimeException('Gagal membaca hasil file ekspor Excel.');
            }

            return $binary;
        } finally {
            if (is_file($xlsxPath)) {
                @unlink($xlsxPath);
            }
        }
    }

    private function writeSummarySheet(Writer $writer, Options $options, array $report): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Ringkasan');
        $sheet->setColumnWidth(32, 1);
        $sheet->setColumnWidth(20, 2);
        $sheet->setColumnWidth(18, 3);
        $sheet->setColumnWidth(18, 4);
        $sheet->setColumnWidth(22, 5);
        $sheet->setColumnWidth(22, 6);
        $sheet->setColumnWidth(22, 7);

        $export = $report['export'];
        $summary = $report['summary'];
        $meta = $export['meta'];
        $rowNumber = 0;

        // Title & Subtitle
        $rowNumber = $this->addRow($writer, $rowNumber, $this->paddedTextRow('LAPORAN KEUANGAN KOS HANDAYANI', 7, $this->titleStyle()), 28);
        $options->mergeCells(0, $rowNumber, 6, $rowNumber, 0);

        $rowNumber = $this->addRow($writer, $rowNumber, $this->paddedTextRow('Ringkasan keuangan, okupansi, dan detail operasional pemilik', 7, $this->subtitleStyle()), 20);
        $options->mergeCells(0, $rowNumber, 6, $rowNumber, 0);

        $rowNumber = $this->addRow($writer, $rowNumber, Row::fromValues([]));

        // Metadata
        $rowNumber = $this->addRow($writer, $rowNumber, new Row([
            $this->textCell('Periode', $this->metaLabelStyle()),
            $this->textCell((string) $meta['period_label'], $this->metaValueStyle()),
            $this->textCell('Cabang', $this->metaLabelStyle()),
            $this->textCell((string) $meta['branch_label'], $this->metaValueStyle()),
            $this->textCell('Tanggal Cetak', $this->metaLabelStyle()),
            $this->textCell((string) $meta['printed_at'], $this->metaValueStyle()),
            new EmptyCell(null, $this->metaValueStyle()),
        ]), 22);
        $options->mergeCells(5, $rowNumber, 6, $rowNumber, 0);

        $rowNumber = $this->addRow($writer, $rowNumber, Row::fromValues([]));

        // 1. Ringkasan Keuangan
        $rowNumber = $this->addSectionTitle($writer, $options, $rowNumber, '1. RINGKASAN KEUANGAN', 7, 0);
        $rowNumber = $this->addTableHeader($writer, $rowNumber, ['Metrik', 'Nilai']);

        $financialRows = [
            ['Total Pemasukan', (int) $export['financial_summary']['total_income'], false],
            ['Pendapatan Sewa Awal', (int) $summary['initial_revenue'], false],
            ['Pendapatan Perpanjangan', (int) $summary['renewal_revenue'], false],
            ['Total Pengeluaran', (int) $export['financial_summary']['total_expenses'], false],
            ['Laba Bersih', (int) $export['financial_summary']['net_balance'], true],
            ['Rata-rata Pendapatan per Kamar', (int) $summary['average_revenue_per_room'], false],
        ];
        foreach ($financialRows as $index => [$label, $value, $isHighlight]) {
            $zebra = $index % 2 === 1;
            $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                $this->textCell($label, $isHighlight ? $this->totalLabelStyle() : $this->cellStyle($zebra)),
                $this->currencyCell($value, $isHighlight ? $this->totalCurrencyStyle() : $this->currencyStyle($zebra)),
            ]), 20);
        }

        $rowNumber = $this->addRow($writer, $rowNumber, Row::fromValues([]));

        // 2. Statistik Properti & Hunian
        $rowNumber = $this->addSectionTitle($writer, $options, $rowNumber, '2. STATISTIK PROPERTI & HUNIAN', 7, 0);
        $rowNumber = $this->addTableHeader($writer, $rowNumber, ['Metrik', 'Nilai']);

        $property = $export['property_summary'];
        $propertyRows = [
            ['Total Kamar', (int) $property['total_rooms'], 'int'],
            ['Kamar Terisi', (int) $property['occupied_rooms'], 'int'],
            ['Kamar Tersedia', (int) $property['vacant_rooms'], 'int'],
            ['Tingkat Hunian', ((float) $property['occupancy_rate']) / 100, 'percent'],
            ['Penyewa Aktif', (int) $summary['active_tenants'], 'int'],
            ['Tingkat Perpanjangan', ((float) $summary['renewal_rate']) / 100, 'percent'],
        ];
        foreach ($propertyRows as $index => [$label, $value, $type]) {
            $zebra = $index % 2 === 1;
            $valueCell = $type === 'percent'
                ? $this->percentCell((float) $value, $this->percentStyle($zebra))
                : $this->integerCell((int) $value, $this->integerStyle($zebra));

            $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                $this->textCell($label, $this->cellStyle($zebra)),
                $valueCell,
            ]), 20);
        }

        $rowNumber = $this->addRow($writer, $rowNumber, Row::fromValues([]));

        // 3. Ringkasan Pembayaran
        $rowNumber = $this->addSectionTitle($writer, $options, $rowNumber, '3. RINGKASAN PEMBAYARAN', 7, 0);
        $rowNumber = $this->addTableHeader($writer, $rowNumber, ['Kategori / Status', 'Jumlah Transaksi']);

        $paymentSummary = $export['payment_summary'];
        $paymentRows = [
            ['Pembayaran Awal', (int) $paymentSummary['initial_count']],
            ['Perpanjangan', (int) $paymentSummary['renewal_count']],
            ['Berhasil', (int) $paymentSummary['successful_count']],
            ['Menunggu Dibayar', (int) $paymentSummary['pending_count']],
            ['Gagal', (int) $paymentSummary['failed_count']],
        ];
        foreach ($paymentRows as $index => [$label, $count]) {
            $zebra = $index % 2 === 1;
            $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                $this->textCell($label, $this->cellStyle($zebra)),
                $this->integerCell($count, $this->integerStyle($zebra)),
            ]), 20);
        }

        $rowNumber = $this->addRow($writer, $rowNumber, Row::fromValues([]));

        // 4. Performa per Cabang
        $rowNumber = $this->addSectionTitle($writer, $options, $rowNumber, '4. PERFORMA PER CABANG', 7, 0);
        $branches = $report['revenue_per_branch'] ?? [];
        if (count($branches) === 0) {
            $rowNumber = $this->addEmptyNoticeRow($writer, $options, $rowNumber, 'Belum ada data cabang untuk periode ini.', 7, 0);
        } else {
            $rowNumber = $this->addTableHeader($writer, $rowNumber, [
                'Cabang',
                'Total Kamar',
                'Kamar Terisi',
                'Tingkat Hunian',
                'Pendapatan',
                'Pengeluaran',
                'Laba Bersih',
            ]);
            $startRow = $rowNumber + 1;
            $sumRooms = 0;
            $sumOccupied = 0;
            $sumRevenue = 0;
            $sumExpense = 0;
            $sumNetProfit = 0;

            foreach ($branches as $index => $branch) {
                $zebra = $index % 2 === 1;
                $rooms = (int) $branch['rooms'];
                $occupied = (int) $branch['occupied_units'];
                $revenue = (int) $branch['revenue'];
                $expense = (int) $branch['expense'];
                $netProfit = (int) $branch['net_profit'];

                $sumRooms += $rooms;
                $sumOccupied += $occupied;
                $sumRevenue += $revenue;
                $sumExpense += $expense;
                $sumNetProfit += $netProfit;

                $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                    $this->textCell((string) $branch['branch_name'], $this->cellStyle($zebra)),
                    $this->integerCell($rooms, $this->integerStyle($zebra)),
                    $this->integerCell($occupied, $this->integerStyle($zebra)),
                    $this->percentCell(((float) $branch['occupancy_rate']) / 100, $this->percentStyle($zebra)),
                    $this->currencyCell($revenue, $this->currencyStyle($zebra)),
                    $this->currencyCell($expense, $this->currencyStyle($zebra)),
                    $this->currencyCell($netProfit, $this->currencyStyle($zebra)),
                ]), 20);
            }

            $endRow = $rowNumber;
            $overallOccupancy = $sumRooms > 0 ? round($sumOccupied / $sumRooms, 4) : 0.0;
            $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                $this->textCell('Total', $this->totalLabelStyle()),
                new FormulaCell("=SUM(B{$startRow}:B{$endRow})", $this->totalIntegerStyle(), $sumRooms),
                new FormulaCell("=SUM(C{$startRow}:C{$endRow})", $this->totalIntegerStyle(), $sumOccupied),
                $this->percentCell($overallOccupancy, $this->totalPercentStyle()),
                new FormulaCell("=SUM(E{$startRow}:E{$endRow})", $this->totalCurrencyStyle(), $sumRevenue),
                new FormulaCell("=SUM(F{$startRow}:F{$endRow})", $this->totalCurrencyStyle(), $sumExpense),
                new FormulaCell("=SUM(G{$startRow}:G{$endRow})", $this->totalCurrencyStyle(), $sumNetProfit),
            ]), 22);
        }

        $rowNumber = $this->addRow($writer, $rowNumber, Row::fromValues([]));

        // 5. Pengeluaran per Kategori
        $rowNumber = $this->addSectionTitle($writer, $options, $rowNumber, '5. PENGELUARAN PER KATEGORI', 4, 0);
        $categories = $export['expense_by_category'] ?? [];
        if (count($categories) === 0) {
            $rowNumber = $this->addEmptyNoticeRow($writer, $options, $rowNumber, 'Tidak ada pengeluaran pada periode dan cabang yang dipilih.', 4, 0);
        } else {
            $rowNumber = $this->addTableHeader($writer, $rowNumber, ['Kategori', 'Jumlah Catatan', 'Persentase', 'Total Pengeluaran']);
            $startRow = $rowNumber + 1;
            $sumTransactions = 0;
            $sumAmount = 0;

            foreach ($categories as $index => $category) {
                $zebra = $index % 2 === 1;
                $transactions = (int) $category['transactions'];
                $amount = (int) $category['amount'];
                $sumTransactions += $transactions;
                $sumAmount += $amount;

                $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                    $this->textCell((string) $category['category'], $this->cellStyle($zebra)),
                    $this->integerCell($transactions, $this->integerStyle($zebra)),
                    $this->percentCell(((float) $category['percentage']) / 100, $this->percentStyle($zebra)),
                    $this->currencyCell($amount, $this->currencyStyle($zebra)),
                ]), 20);
            }

            $endRow = $rowNumber;
            $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                $this->textCell('Total', $this->totalLabelStyle()),
                new FormulaCell("=SUM(B{$startRow}:B{$endRow})", $this->totalIntegerStyle(), $sumTransactions),
                $this->percentCell($sumAmount > 0 ? 1.0 : 0.0, $this->totalPercentStyle()),
                new FormulaCell("=SUM(D{$startRow}:D{$endRow})", $this->totalCurrencyStyle(), $sumAmount),
            ]), 22);
        }

        $rowNumber = $this->addRow($writer, $rowNumber, Row::fromValues([]));

        // 6. Pengeluaran per Cabang
        $rowNumber = $this->addSectionTitle($writer, $options, $rowNumber, '6. PENGELUARAN PER CABANG', 3, 0);
        $expenseBranches = $export['expense_by_branch'] ?? [];
        if (count($expenseBranches) === 0) {
            $this->addEmptyNoticeRow($writer, $options, $rowNumber, 'Tidak ada pengeluaran cabang pada periode yang dipilih.', 3, 0);
        } else {
            $rowNumber = $this->addTableHeader($writer, $rowNumber, ['Cabang', 'Jumlah Catatan', 'Total Pengeluaran']);
            $startRow = $rowNumber + 1;
            $sumTransactions = 0;
            $sumAmount = 0;

            foreach ($expenseBranches as $index => $branch) {
                $zebra = $index % 2 === 1;
                $transactions = (int) $branch['transactions'];
                $amount = (int) $branch['amount'];
                $sumTransactions += $transactions;
                $sumAmount += $amount;

                $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                    $this->textCell((string) $branch['branch_name'], $this->cellStyle($zebra)),
                    $this->integerCell($transactions, $this->integerStyle($zebra)),
                    $this->currencyCell($amount, $this->currencyStyle($zebra)),
                ]), 20);
            }

            $endRow = $rowNumber;
            $this->addRow($writer, $rowNumber, new Row([
                $this->textCell('Total', $this->totalLabelStyle()),
                new FormulaCell("=SUM(B{$startRow}:B{$endRow})", $this->totalIntegerStyle(), $sumTransactions),
                new FormulaCell("=SUM(C{$startRow}:C{$endRow})", $this->totalCurrencyStyle(), $sumAmount),
            ]), 22);
        }
    }

    private function writeMonthlyTrendSheet(Writer $writer, Options $options, array $report): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheetIndex = $sheet->getIndex();
        $sheet->setName('Tren Bulanan');
        $sheet->setSheetView((new SheetView())->setFreezeRow(3));
        $sheet->setColumnWidth(16, 1);
        $sheet->setColumnWidth(20, 2, 3, 4, 5, 6);
        $sheet->setColumnWidth(14, 7);
        $sheet->setColumnWidth(18, 8);

        $meta = $report['export']['meta'];
        $year = $report['filters']['year'] ?? '';
        $rowNumber = 0;

        $rowNumber = $this->addRow(
            $writer,
            $rowNumber,
            $this->paddedTextRow("TREN KEUANGAN BULANAN — TAHUN {$year} ({$meta['branch_label']})", 8, $this->titleStyle()),
            26,
        );
        $options->mergeCells(0, $rowNumber, 7, $rowNumber, $sheetIndex);

        $rowNumber = $this->addTableHeader($writer, $rowNumber, [
            'Bulan',
            'Sewa Awal',
            'Perpanjangan',
            'Total Pendapatan',
            'Pengeluaran',
            'Laba Bersih',
            'Unit Terisi',
            'Tingkat Hunian',
        ]);

        $trend = $report['monthly_trend'] ?? [];
        $startRow = $rowNumber + 1;
        $sumInitial = 0;
        $sumRenewal = 0;
        $sumRevenue = 0;
        $sumExpense = 0;
        $sumNetProfit = 0;

        foreach ($trend as $index => $item) {
            $zebra = $index % 2 === 1;
            $initial = (int) $item['initial_revenue'];
            $renewal = (int) $item['renewal_revenue'];
            $revenue = (int) $item['revenue'];
            $expense = (int) $item['expense'];
            $netProfit = (int) $item['net_profit'];

            $sumInitial += $initial;
            $sumRenewal += $renewal;
            $sumRevenue += $revenue;
            $sumExpense += $expense;
            $sumNetProfit += $netProfit;

            $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                $this->textCell((string) $item['label'], $this->cellStyle($zebra)),
                $this->currencyCell($initial, $this->currencyStyle($zebra)),
                $this->currencyCell($renewal, $this->currencyStyle($zebra)),
                $this->currencyCell($revenue, $this->currencyStyle($zebra)),
                $this->currencyCell($expense, $this->currencyStyle($zebra)),
                $this->currencyCell($netProfit, $this->currencyStyle($zebra)),
                $this->integerCell((int) $item['occupied_units'], $this->integerStyle($zebra)),
                $this->percentCell(((float) $item['occupancy_rate']) / 100, $this->percentStyle($zebra)),
            ]), 20);
        }

        if (count($trend) > 0) {
            $endRow = $rowNumber;
            $this->addRow($writer, $rowNumber, new Row([
                $this->textCell('Total Tahunan', $this->totalLabelStyle()),
                new FormulaCell("=SUM(B{$startRow}:B{$endRow})", $this->totalCurrencyStyle(), $sumInitial),
                new FormulaCell("=SUM(C{$startRow}:C{$endRow})", $this->totalCurrencyStyle(), $sumRenewal),
                new FormulaCell("=SUM(D{$startRow}:D{$endRow})", $this->totalCurrencyStyle(), $sumRevenue),
                new FormulaCell("=SUM(E{$startRow}:E{$endRow})", $this->totalCurrencyStyle(), $sumExpense),
                new FormulaCell("=SUM(F{$startRow}:F{$endRow})", $this->totalCurrencyStyle(), $sumNetProfit),
                new EmptyCell(null, $this->totalLabelStyle()),
                new EmptyCell(null, $this->totalLabelStyle()),
            ]), 22);
        }
    }

    private function writeTransactionsSheet(Writer $writer, Options $options, array $report): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheetIndex = $sheet->getIndex();
        $sheet->setName('Detail Pembayaran');
        $sheet->setSheetView((new SheetView())->setFreezeRow(3));
        $sheet->setColumnWidth(16, 1);
        $sheet->setColumnWidth(24, 2);
        $sheet->setColumnWidth(20, 3);
        $sheet->setColumnWidth(22, 4);
        $sheet->setColumnWidth(20, 5);
        $sheet->setColumnWidth(20, 6);
        $sheet->setColumnWidth(16, 7);

        $meta = $report['export']['meta'];
        $transactions = $report['export']['transactions'] ?? [];
        $rowNumber = 0;

        $rowNumber = $this->addRow(
            $writer,
            $rowNumber,
            $this->paddedTextRow("DETAIL PEMBAYARAN — {$meta['period_label']} ({$meta['branch_label']})", 7, $this->titleStyle()),
            26,
        );
        $options->mergeCells(0, $rowNumber, 6, $rowNumber, $sheetIndex);

        $headerRow = $this->addTableHeader($writer, $rowNumber, [
            'Tanggal',
            'Penyewa',
            'Kamar',
            'Cabang',
            'Jenis Pembayaran',
            'Nominal',
            'Status',
        ]);
        $rowNumber = $headerRow;

        if (count($transactions) === 0) {
            $this->addEmptyNoticeRow($writer, $options, $rowNumber, 'Tidak ada pembayaran pada periode dan cabang yang dipilih.', 7, $sheetIndex);

            return;
        }

        $startRow = $rowNumber + 1;
        $sumAmount = 0;

        foreach ($transactions as $index => $transaction) {
            $zebra = $index % 2 === 1;
            $amount = (int) $transaction['amount'];
            $status = (string) $transaction['status'];
            $sumAmount += $amount;

            $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                $this->textCell((string) ($transaction['date'] ?: '-'), $this->cellStyle($zebra)),
                $this->textCell((string) $transaction['tenant_name'], $this->cellStyle($zebra)),
                $this->textCell((string) $transaction['room_name'], $this->cellStyle($zebra)),
                $this->textCell((string) $transaction['branch_name'], $this->cellStyle($zebra)),
                $this->textCell((string) $transaction['payment_type'], $this->cellStyle($zebra)),
                $this->currencyCell($amount, $this->currencyStyle($zebra)),
                $this->textCell($status, $this->statusStyle($status, $zebra)),
            ]), 20);
        }

        $endRow = $rowNumber;
        $sheet->setAutoFilter(new AutoFilter(0, $headerRow, 6, $endRow));

        $rowNumber = $this->addRow($writer, $rowNumber, new Row([
            $this->textCell('Total ('.count($transactions).' transaksi)', $this->totalLabelStyle()),
            new EmptyCell(null, $this->totalLabelStyle()),
            new EmptyCell(null, $this->totalLabelStyle()),
            new EmptyCell(null, $this->totalLabelStyle()),
            new EmptyCell(null, $this->totalLabelStyle()),
            new FormulaCell("=SUM(F{$startRow}:F{$endRow})", $this->totalCurrencyStyle(), $sumAmount),
            new EmptyCell(null, $this->totalLabelStyle()),
        ]), 22);
        $options->mergeCells(0, $rowNumber, 4, $rowNumber, $sheetIndex);
    }

    private function writeExpensesSheet(Writer $writer, Options $options, array $report): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheetIndex = $sheet->getIndex();
        $sheet->setName('Detail Pengeluaran');
        $sheet->setSheetView((new SheetView())->setFreezeRow(3));
        $sheet->setColumnWidth(16, 1);
        $sheet->setColumnWidth(22, 2);
        $sheet->setColumnWidth(20, 3);
        $sheet->setColumnWidth(40, 4);
        $sheet->setColumnWidth(20, 5);
        $sheet->setColumnWidth(12, 6);

        $meta = $report['export']['meta'];
        $expenses = $report['export']['expenses'] ?? [];
        $rowNumber = 0;

        $rowNumber = $this->addRow(
            $writer,
            $rowNumber,
            $this->paddedTextRow("DETAIL PENGELUARAN — {$meta['period_label']} ({$meta['branch_label']})", 6, $this->titleStyle()),
            26,
        );
        $options->mergeCells(0, $rowNumber, 5, $rowNumber, $sheetIndex);

        $headerRow = $this->addTableHeader($writer, $rowNumber, [
            'Tanggal',
            'Cabang',
            'Kategori',
            'Deskripsi',
            'Nominal',
            'Bukti',
        ]);
        $rowNumber = $headerRow;

        if (count($expenses) === 0) {
            $this->addEmptyNoticeRow($writer, $options, $rowNumber, 'Tidak ada pengeluaran pada periode dan cabang yang dipilih.', 6, $sheetIndex);

            return;
        }

        $startRow = $rowNumber + 1;
        $sumAmount = 0;

        foreach ($expenses as $index => $expense) {
            $zebra = $index % 2 === 1;
            $amount = (int) $expense['amount'];
            $sumAmount += $amount;

            $rowNumber = $this->addRow($writer, $rowNumber, new Row([
                $this->textCell((string) ($expense['date'] ?: '-'), $this->cellStyle($zebra)),
                $this->textCell((string) $expense['branch_name'], $this->cellStyle($zebra)),
                $this->textCell((string) $expense['category'], $this->cellStyle($zebra)),
                $this->textCell((string) $expense['description'], $this->cellStyle($zebra, wrap: true)),
                $this->currencyCell($amount, $this->currencyStyle($zebra)),
                $this->textCell((string) $expense['receipt'], $this->centeredCellStyle($zebra)),
            ]), 20);
        }

        $endRow = $rowNumber;
        $sheet->setAutoFilter(new AutoFilter(0, $headerRow, 5, $endRow));

        $rowNumber = $this->addRow($writer, $rowNumber, new Row([
            $this->textCell('Total ('.count($expenses).' catatan)', $this->totalLabelStyle()),
            new EmptyCell(null, $this->totalLabelStyle()),
            new EmptyCell(null, $this->totalLabelStyle()),
            new EmptyCell(null, $this->totalLabelStyle()),
            new FormulaCell("=SUM(E{$startRow}:E{$endRow})", $this->totalCurrencyStyle(), $sumAmount),
            new EmptyCell(null, $this->totalLabelStyle()),
        ]), 22);
        $options->mergeCells(0, $rowNumber, 3, $rowNumber, $sheetIndex);
    }

    private function addRow(Writer $writer, int $currentRow, Row $row, ?float $height = null): int
    {
        if ($height !== null) {
            $row->setHeight($height);
        }

        $writer->addRow($row);

        return $currentRow + 1;
    }

    private function addSectionTitle(
        Writer $writer,
        Options $options,
        int $currentRow,
        string $title,
        int $spanColumns,
        int $sheetIndex,
    ): int {
        $rowNumber = $this->addRow($writer, $currentRow, $this->paddedTextRow($title, $spanColumns, $this->sectionTitleStyle()), 22);
        if ($spanColumns > 1) {
            $options->mergeCells(0, $rowNumber, $spanColumns - 1, $rowNumber, $sheetIndex);
        }

        return $rowNumber;
    }

    /**
     * @param list<string> $headers
     */
    private function addTableHeader(Writer $writer, int $currentRow, array $headers): int
    {
        $cells = array_map(
            fn (string $label): Cell => $this->textCell($label, $this->tableHeaderStyle()),
            $headers,
        );

        return $this->addRow($writer, $currentRow, new Row($cells), 22);
    }

    private function addEmptyNoticeRow(
        Writer $writer,
        Options $options,
        int $currentRow,
        string $message,
        int $spanColumns,
        int $sheetIndex,
    ): int {
        $rowNumber = $this->addRow($writer, $currentRow, $this->paddedTextRow($message, $spanColumns, $this->emptyNoticeStyle()), 22);
        if ($spanColumns > 1) {
            $options->mergeCells(0, $rowNumber, $spanColumns - 1, $rowNumber, $sheetIndex);
        }

        return $rowNumber;
    }

    private function paddedTextRow(string $text, int $columnCount, Style $style): Row
    {
        $cells = [$this->textCell($text, $style)];
        for ($i = 1; $i < $columnCount; $i++) {
            $cells[] = new EmptyCell(null, $style);
        }

        return new Row($cells);
    }

    private function textCell(string $value, Style $style): StringCell
    {
        return new StringCell($value, $style);
    }

    private function currencyCell(int $value, Style $style): NumericCell
    {
        return new NumericCell($value, $style);
    }

    private function integerCell(int $value, Style $style): NumericCell
    {
        return new NumericCell($value, $style);
    }

    private function percentCell(float $value, Style $style): NumericCell
    {
        return new NumericCell($value, $style);
    }

    private function thinBorder(string $color = self::COLOR_BORDER): Border
    {
        return new Border(
            new BorderPart(Border::TOP, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::BOTTOM, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::LEFT, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
            new BorderPart(Border::RIGHT, $color, Border::WIDTH_THIN, Border::STYLE_SOLID),
        );
    }

    private function titleStyle(): Style
    {
        return (new Style())
            ->setFontBold()
            ->setFontSize(14)
            ->setFontColor(self::COLOR_BRAND_DARK)
            ->setBackgroundColor(self::COLOR_BRAND_TINT)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function subtitleStyle(): Style
    {
        return (new Style())
            ->setFontSize(10)
            ->setFontColor(self::COLOR_MUTED)
            ->setBackgroundColor(self::COLOR_BRAND_TINT)
            ->setCellAlignment(CellAlignment::LEFT)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function metaLabelStyle(): Style
    {
        return (new Style())
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(self::COLOR_MUTED)
            ->setBackgroundColor(self::COLOR_BRAND_TINT)
            ->setBorder($this->thinBorder())
            ->setCellAlignment(CellAlignment::LEFT)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function metaValueStyle(): Style
    {
        return (new Style())
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(self::COLOR_TEXT)
            ->setBackgroundColor('FFFFFF')
            ->setBorder($this->thinBorder())
            ->setCellAlignment(CellAlignment::LEFT)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function sectionTitleStyle(): Style
    {
        return (new Style())
            ->setFontBold()
            ->setFontSize(11)
            ->setFontColor(self::COLOR_BRAND_DARK)
            ->setBackgroundColor(self::COLOR_BRAND_TINT)
            ->setBorder(new Border(
                new BorderPart(Border::BOTTOM, self::COLOR_BRAND_PRIMARY, Border::WIDTH_MEDIUM, Border::STYLE_SOLID),
            ))
            ->setCellAlignment(CellAlignment::LEFT)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function tableHeaderStyle(): Style
    {
        return (new Style())
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor('FFFFFF')
            ->setBackgroundColor(self::COLOR_BRAND_PRIMARY)
            ->setBorder($this->thinBorder(self::COLOR_BRAND_DARK))
            ->setCellAlignment(CellAlignment::LEFT)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function cellStyle(bool $zebra = false, bool $wrap = false): Style
    {
        $style = (new Style())
            ->setFontSize(10)
            ->setFontColor(self::COLOR_TEXT)
            ->setBorder($this->thinBorder())
            ->setCellAlignment(CellAlignment::LEFT)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);

        if ($zebra) {
            $style->setBackgroundColor(self::COLOR_ZEBRA_ROW);
        }

        if ($wrap) {
            $style->setShouldWrapText(true);
        }

        return $style;
    }

    private function centeredCellStyle(bool $zebra = false): Style
    {
        return $this->cellStyle($zebra)->setCellAlignment(CellAlignment::CENTER);
    }

    private function currencyStyle(bool $zebra = false): Style
    {
        return $this->cellStyle($zebra)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setFormat(self::CURRENCY_FORMAT);
    }

    private function integerStyle(bool $zebra = false): Style
    {
        return $this->cellStyle($zebra)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setFormat(self::INTEGER_FORMAT);
    }

    private function percentStyle(bool $zebra = false): Style
    {
        return $this->cellStyle($zebra)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setFormat(self::PERCENT_FORMAT);
    }

    private function statusStyle(string $status, bool $zebra = false): Style
    {
        $color = match ($status) {
            'Lunas' => self::COLOR_BRAND_PRIMARY,
            'Gagal' => self::COLOR_FAILED,
            default => self::COLOR_PENDING,
        };

        return $this->cellStyle($zebra)
            ->setFontBold()
            ->setFontColor($color)
            ->setCellAlignment(CellAlignment::CENTER);
    }

    private function totalLabelStyle(): Style
    {
        return (new Style())
            ->setFontBold()
            ->setFontSize(10)
            ->setFontColor(self::COLOR_BRAND_DARK)
            ->setBackgroundColor(self::COLOR_TOTAL_BG)
            ->setBorder($this->thinBorder(self::COLOR_BRAND_PRIMARY))
            ->setCellAlignment(CellAlignment::LEFT)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }

    private function totalCurrencyStyle(): Style
    {
        return $this->totalLabelStyle()
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setFormat(self::CURRENCY_FORMAT);
    }

    private function totalIntegerStyle(): Style
    {
        return $this->totalLabelStyle()
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setFormat(self::INTEGER_FORMAT);
    }

    private function totalPercentStyle(): Style
    {
        return $this->totalLabelStyle()
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setFormat(self::PERCENT_FORMAT);
    }

    private function emptyNoticeStyle(): Style
    {
        return (new Style())
            ->setFontItalic()
            ->setFontSize(10)
            ->setFontColor(self::COLOR_MUTED)
            ->setBackgroundColor(self::COLOR_ZEBRA_ROW)
            ->setBorder($this->thinBorder())
            ->setCellAlignment(CellAlignment::CENTER)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
    }
}
