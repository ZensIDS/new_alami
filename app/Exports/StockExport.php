<?php

namespace App\Exports;

use App\Models\PembelianProduct;
use App\Models\Penjualan;
use App\Models\PenjualanItem;
use App\Models\Product;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\RefundPembelian;
use App\Models\RefundPembelianItem;
use App\Models\Stock;
use App\Models\StockMovement;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Rekap stok harian.
 *
 * Dibuat langsung dari kode (tanpa file template). Tabel utama berisi
 * Customer PO x produk (3 satuan per produk), maksimal 4 produk per halaman
 * cetak (A4 landscape): tiap 4 produk menjadi satu sheet, dan tiap sheet
 * mengulang kolom No + Customer PO serta baris header. Ringkasan stok (stok awal, produksi, retur, total, penjualan,
 * sisa stok) ada di sheet terakhir.
 */
class StockExport
{
    public const PRODUCTS_PER_PAGE = 4;

    protected string $dateFrom;

    protected string $dateTo;

    protected array $settings;

    public function __construct(string $dateFrom, string $dateTo, array $settings = [])
    {
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
        $this->settings = $settings;
    }

    /**
     * Data siap pakai untuk Excel maupun PDF.
     *
     * @return array{products: array, rows: array, chunks: array, summary: array, sections: array, period: string, settings: array}
     */
    public function data(): array
    {
        $data = $this->buildData();
        $products = $data['products'];

        $chunks = [];
        foreach (array_chunk($products, self::PRODUCTS_PER_PAGE, true) as $chunkProducts) {
            $chunks[] = array_values($chunkProducts);
        }

        return [
            'products' => $products,
            'rows' => $data['rows'],
            'chunks' => $chunks,
            'summary' => $data['summary'],
            'sections' => $this->buildSections($products, $data['summary']),
            'period' => $this->periodLabel(),
            'dateLabel' => $this->dateLabel(),
            'settings' => $this->settings,
            'hasData' => $data['hasData'],
        ];
    }

    /**
     * Jumlah per satuan (kecil, besar, terbesar) sebuah produk.
     */
    public function quantitiesFor(Product $product, float $qty): array
    {
        return $this->equivalentQuantities($product, $qty);
    }

    public function store(string $outputPath): string
    {
        $data = $this->data();

        $spreadsheet = new Spreadsheet();

        $chunks = $data['chunks'] === [] ? [[]] : $data['chunks'];
        $totalParts = count($chunks);
        foreach ($chunks as $index => $chunkProducts) {
            $sheet = $index === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->setTitle($totalParts > 1 ? 'Rekap Stok '.($index + 1) : 'Rekap Stok');
            $this->buildMainSheet($sheet, $data, $chunkProducts, $index + 1, $totalParts);
        }

        $summarySheet = $spreadsheet->createSheet();
        $summarySheet->setTitle('Ringkasan Stok');
        $this->buildSummarySheet($summarySheet, $data);

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $writer->save($outputPath);
        $spreadsheet->disconnectWorksheets();

        return $outputPath;
    }

    // ------------------------------------------------------------------
    // Sheet 1: Customer PO x produk
    // ------------------------------------------------------------------

    protected function buildMainSheet(Worksheet $sheet, array $data, array $products, int $part, int $totalParts): void
    {
        $rows = $data['rows'];
        $productCount = count($products);
        $lastColumnIndex = max(3, 2 + ($productCount * 3));
        $lastColumn = Coordinate::stringFromColumnIndex($lastColumnIndex);

        $this->writeCompanyHeader($sheet, $data, $lastColumn, $part, $totalParts);

        // Baris header tabel: 6 (nama produk) dan 7 (satuan). Data mulai baris 8.
        $headerTop = 6;
        $headerBottom = 7;
        $firstDataRow = 8;

        $sheet->setCellValue('A'.$headerTop, 'No');
        $sheet->mergeCells('A'.$headerTop.':A'.$headerBottom);
        $sheet->setCellValue('B'.$headerTop, 'Customer PO');
        $sheet->mergeCells('B'.$headerTop.':B'.$headerBottom);

        if ($productCount === 0) {
            $sheet->setCellValue('C'.$headerTop, 'Tidak ada data');
            $sheet->mergeCells('C'.$headerTop.':C'.$headerBottom);
            $sheet->getStyle('A'.$headerTop.':C'.$headerBottom)->applyFromArray($this->headerStyle());
            $sheet->setCellValue('A'.$firstDataRow, 'Tidak ada data stok pada periode yang dipilih.');
            $sheet->mergeCells('A'.$firstDataRow.':C'.$firstDataRow);
            $sheet->getStyle('A'.$firstDataRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $this->applyPageSetup($sheet, $lastColumnIndex, $headerTop, $headerBottom);

            return;
        }

        foreach ($products as $index => $product) {
            $start = 3 + ($index * 3);
            $startColumn = Coordinate::stringFromColumnIndex($start);
            $endColumn = Coordinate::stringFromColumnIndex($start + 2);

            $sheet->setCellValue($startColumn.$headerTop, $product->name);
            $sheet->mergeCells($startColumn.$headerTop.':'.$endColumn.$headerTop);
            $sheet->setCellValue($startColumn.$headerBottom, $product->satuan ?: 'PCS');
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($start + 1).$headerBottom, $product->satuan_besar ?: '-');
            $sheet->setCellValue($endColumn.$headerBottom, $product->satuan_terbesar ?: '-');
        }

        $rowNumber = $firstDataRow;
        foreach ($rows as $index => $row) {
            $sheet->setCellValue('A'.$rowNumber, $index + 1);
            $sheet->setCellValue('B'.$rowNumber, $row['name']);

            foreach ($products as $productIndex => $product) {
                $values = $this->equivalentQuantities($product, (float) ($row['quantities'][$product->id] ?? 0));
                $start = 3 + ($productIndex * 3);
                foreach ($values as $offset => $value) {
                    $sheet->setCellValue(Coordinate::stringFromColumnIndex($start + $offset).$rowNumber, $value);
                }
            }
            $rowNumber++;
        }

        $lastDataRow = $rowNumber - 1;
        $totalRow = $rowNumber;
        $sheet->setCellValue('A'.$totalRow, 'TOTAL');
        $sheet->mergeCells('A'.$totalRow.':B'.$totalRow);
        for ($column = 3; $column <= $lastColumnIndex; $column++) {
            $letter = Coordinate::stringFromColumnIndex($column);
            $sheet->setCellValue($letter.$totalRow, '=SUM('.$letter.$firstDataRow.':'.$letter.$lastDataRow.')');
        }

        $sheet->getStyle('A'.$headerTop.':'.$lastColumn.$headerBottom)->applyFromArray($this->headerStyle());
        $sheet->getStyle('A'.$firstDataRow.':'.$lastColumn.$totalRow)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('A'.$firstDataRow.':A'.$lastDataRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B'.$firstDataRow.':B'.$lastDataRow)->getAlignment()->setWrapText(true);
        $sheet->getStyle('C'.$firstDataRow.':'.$lastColumn.$totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('C'.$firstDataRow.':'.$lastColumn.$totalRow)->getNumberFormat()->setFormatCode('#,##0.##');
        $sheet->getStyle('A'.$totalRow.':'.$lastColumn.$totalRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']],
        ]);

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(28);
        for ($column = 3; $column <= $lastColumnIndex; $column++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setWidth(11);
        }

        $sheet->freezePane('C'.$firstDataRow);
        $this->applyPageSetup($sheet, $lastColumnIndex, $headerTop, $headerBottom);
    }

    protected function writeCompanyHeader(Worksheet $sheet, array $data, string $lastColumn, int $part, int $totalParts): void
    {
        $settings = $data['settings'];

        $lines = [
            [1, $settings['name'] ?? 'NAMA PERUSAHAAN', ['font' => ['bold' => true, 'size' => 14]]],
            [2, (string) ($settings['address'] ?? ''), ['font' => ['size' => 9]]],
            [3, trim((string) ($settings['telp'] ?? '')) !== '' ? 'Telp: '.$settings['telp'] : '', ['font' => ['size' => 9]]],
            [4, 'REKAP STOK HARIAN', ['font' => ['bold' => true, 'size' => 12]]],
            [5, 'Periode: '.$data['period'].($totalParts > 1 ? '   |   Bagian '.$part.' dari '.$totalParts : ''), ['font' => ['size' => 10]]],
        ];

        foreach ($lines as [$row, $text, $style]) {
            $sheet->setCellValue('A'.$row, $text);
            $sheet->mergeCells('A'.$row.':'.$lastColumn.$row);
            $style['alignment'] = ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER];
            $sheet->getStyle('A'.$row)->applyFromArray($style);
        }
    }

    protected function applyPageSetup(Worksheet $sheet, int $lastColumnIndex, int $headerTop, int $headerBottom): void
    {
        $setup = $sheet->getPageSetup();
        $setup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $setup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        // Maksimal 4 produk per sheet = 14 kolom, selalu muat 1 halaman lebar.
        $setup->setFitToPage(true);
        $setup->setFitToWidth(1);
        $setup->setFitToHeight(0);
        $setup->setHorizontalCentered(true);
        $setup->setRowsToRepeatAtTopByStartAndEnd($headerTop, $headerBottom);

        $margins = $sheet->getPageMargins();
        $margins->setTop(0.5);
        $margins->setBottom(0.5);
        $margins->setLeft(0.4);
        $margins->setRight(0.4);

        $sheet->getHeaderFooter()->setOddFooter('&LRekap Stok Harian&CHalaman &P dari &N&R&D');
    }

    protected function headerStyle(): array
    {
        return [
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9EAF7']],
        ];
    }

    // ------------------------------------------------------------------
    // Sheet 2: ringkasan stok
    // ------------------------------------------------------------------

    protected function buildSummarySheet(Worksheet $sheet, array $data): void
    {
        $settings = $data['settings'];
        $sheet->setCellValue('A1', $settings['name'] ?? 'NAMA PERUSAHAAN');
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->applyFromArray(['font' => ['bold' => true, 'size' => 14], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
        $sheet->setCellValue('A2', 'RINGKASAN STOK HARIAN');
        $sheet->mergeCells('A2:F2');
        $sheet->getStyle('A2')->applyFromArray(['font' => ['bold' => true, 'size' => 12], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
        $sheet->setCellValue('A3', $data['dateLabel']);
        $sheet->mergeCells('A3:F3');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headerRow = 5;
        foreach (['Keterangan', 'Produk', 'Satuan Kecil', 'Satuan Besar', 'Satuan Terbesar', 'Satuan'] as $i => $title) {
            $sheet->setCellValueByColumnAndRow($i + 1, $headerRow, $title);
        }
        $sheet->getStyle('A'.$headerRow.':F'.$headerRow)->applyFromArray($this->headerStyle());

        if (! $data['hasData'] || $data['products'] === []) {
            $sheet->setCellValue('A'.($headerRow + 1), 'Tidak ada data stok pada periode yang dipilih.');
            $sheet->mergeCells('A'.($headerRow + 1).':F'.($headerRow + 1));
            $sheet->getStyle('A'.($headerRow + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        } else {
            $row = $headerRow + 1;
            foreach ($data['sections'] as $section) {
                $sectionStart = $row;
                foreach ($section['items'] as $item) {
                    $sheet->setCellValue('A'.$row, $row === $sectionStart ? $section['label'] : '');
                    $sheet->setCellValue('B'.$row, $item['product']->name);
                    $sheet->setCellValue('C'.$row, $item['values'][0]);
                    $sheet->setCellValue('D'.$row, $item['values'][1]);
                    $sheet->setCellValue('E'.$row, $item['values'][2]);
                    $sheet->setCellValue('F'.$row, $item['units']);
                    $row++;
                }
                if ($row - 1 > $sectionStart) {
                    $sheet->mergeCells('A'.$sectionStart.':A'.($row - 1));
                }
                // Garis tebal pemisah antar bagian.
                $sheet->getStyle('A'.$sectionStart.':F'.($row - 1))->getBorders()->getOutline()->setBorderStyle(Border::BORDER_MEDIUM);
            }

            $last = $row - 1;
            $sheet->getStyle('A'.($headerRow + 1).':F'.$last)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('A'.($headerRow + 1).':A'.$last)->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('C'.($headerRow + 1).':E'.$last)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('C'.($headerRow + 1).':E'.$last)->getNumberFormat()->setFormatCode('#,##0.##');
            $sheet->getStyle('F'.($headerRow + 1).':F'.$last)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        foreach (['A' => 14, 'B' => 30, 'C' => 13, 'D' => 13, 'E' => 15, 'F' => 20] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $setup = $sheet->getPageSetup();
        $setup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $setup->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
        $setup->setFitToPage(true);
        $setup->setFitToWidth(1);
        $setup->setFitToHeight(0);
        $setup->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);
        $sheet->getPageMargins()->setLeft(0.5)->setRight(0.5);
        $sheet->getHeaderFooter()->setOddFooter('&LRingkasan Stok&CHalaman &P dari &N&R&D');
    }

    /**
     * Susun bagian ringkasan: Stok Awal, Produksi, Retur, Total, Penjualan, Sisa Stok.
     */
    protected function buildSections(array $products, array $summary): array
    {
        $labels = [
            'stok_awal' => 'Stok Awal',
            'produksi' => 'Produksi',
            'retur' => 'Retur',
            'total' => 'Total',
            'penjualan' => 'Penjualan',
            'sisa' => 'Sisa Stok',
        ];

        $sections = [];
        foreach ($labels as $key => $label) {
            $items = [];
            foreach ($products as $product) {
                $row = $summary[$product->id] ?? ['stok_awal' => 0, 'produksi' => 0, 'retur' => 0, 'penjualan' => 0];
                $total = $row['stok_awal'] + $row['produksi'] + $row['retur'];
                $qty = match ($key) {
                    'total' => $total,
                    'sisa' => $total - $row['penjualan'],
                    default => $row[$key],
                };

                $items[] = [
                    'product' => $product,
                    'values' => $this->equivalentQuantities($product, (float) $qty),
                    'units' => ($product->satuan ?: 'PCS').' / '.($product->satuan_besar ?: '-').' / '.($product->satuan_terbesar ?: '-'),
                ];
            }
            $sections[] = ['key' => $key, 'label' => $label, 'items' => $items];
        }

        return $sections;
    }

    protected function periodLabel(): string
    {
        return Carbon::parse($this->dateFrom)->format('d/m/Y').' s/d '.Carbon::parse($this->dateTo)->format('d/m/Y');
    }

    protected function dateLabel(): string
    {
        $from = Carbon::parse($this->dateFrom)->locale('id');
        $to = Carbon::parse($this->dateTo)->locale('id');
        $label = $from->translatedFormat('d F Y').' '.mb_strtoupper($from->translatedFormat('l'), 'UTF-8');
        if (! $from->isSameDay($to)) {
            $label .= ' s/d '.$to->translatedFormat('d F Y').' '.mb_strtoupper($to->translatedFormat('l'), 'UTF-8');
        }

        return $label;
    }

    // ------------------------------------------------------------------
    // Pengambilan data (logika tidak berubah dari versi sebelumnya)
    // ------------------------------------------------------------------

    protected function buildData(): array
    {
        $lines = PembelianProduct::with(['product', 'pembelian'])
            ->whereHas('pembelian', function ($query) {
                $query->whereDate('created_at', '>=', $this->dateFrom)
                    ->whereDate('created_at', '<=', $this->dateTo);
            })
            ->orderBy('product_id')
            ->get();

        $products = [];
        $matrix = [];
        $productionByProduct = [];

        foreach ($lines as $line) {
            $product = $line->product;
            if (! $product) {
                continue;
            }

            $products[$product->id] = $product;
            $customerPo = trim((string) ($line->pembelian?->customer_po ?? '')) ?: 'Tanpa Customer PO';
            $receivedQty = (float) ($line->qty_diterima ?? 0);
            $qty = $receivedQty > 0 ? $receivedQty : (float) ($line->qty ?? 0);
            $matrix[$customerPo][$product->id] = ($matrix[$customerPo][$product->id] ?? 0) + $qty;
            $productionByProduct[$product->id] = ($productionByProduct[$product->id] ?? 0) + $qty;
        }

        $hasData = $products !== [];

        if (! $hasData) {
            Product::orderBy('name')->get()->each(function (Product $product) use (&$products) {
                $products[$product->id] = $product;
            });
        }

        $products = collect($products)->sortBy('name')->values()->all();
        $rows = collect($matrix)
            ->sortKeys()
            ->map(fn (array $quantities, string $customerPo) => [
                'name' => $customerPo,
                'quantities' => $quantities,
            ])
            ->values()
            ->all();

        if ($rows === []) {
            $rows[] = ['name' => 'Tidak ada data', 'quantities' => []];
        }

        return [
            'products' => $products,
            'rows' => $rows,
            'summary' => $this->buildStockSummary($products, $productionByProduct),
            'hasData' => $hasData,
        ];
    }

    protected function buildStockSummary(array $products, array $productionByProduct): array
    {
        $from = Carbon::parse($this->dateFrom)->startOfDay();
        $to = Carbon::parse($this->dateTo)->endOfDay();
        $productIds = collect($products)->pluck('id')->values();

        $movements = StockMovement::query()
            ->whereIn('product_id', $productIds)
            ->where('created_at', '<=', $to)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $movementGroups = $movements->groupBy('product_id');
        $periodMovements = $movements->filter(fn (StockMovement $movement) =>
            $movement->created_at && $movement->created_at->betweenIncluded($from, $to)
        );

        $summary = [];
        foreach ($products as $product) {
            $productMovements = $movementGroups->get($product->id, collect());
            $beforeMovements = $productMovements->filter(fn (StockMovement $movement) =>
                $movement->created_at && $movement->created_at->lt($from)
            );
            $openingMovement = $beforeMovements->last();

            if ($openingMovement && $openingMovement->balance !== null) {
                $opening = (float) $openingMovement->balance;
            } elseif ($openingMovement) {
                $opening = (float) $beforeMovements->sum(
                    fn (StockMovement $movement) => (float) ($movement->qty_in ?? 0) - (float) ($movement->qty_out ?? 0)
                );
            } else {
                $firstPeriodMovement = $productMovements->first(fn (StockMovement $movement) =>
                    $movement->created_at && $movement->created_at->gte($from)
                );
                $opening = $firstPeriodMovement && $firstPeriodMovement->balance !== null
                    ? (float) $firstPeriodMovement->balance
                        - (float) ($firstPeriodMovement->qty_in ?? 0)
                        + (float) ($firstPeriodMovement->qty_out ?? 0)
                    : (float) Stock::query()
                        ->where('product_id', $product->id)
                        ->where('created_at', '<', $from)
                        ->sum('qty');
            }

            $summary[$product->id] = [
                'stok_awal' => $opening,
                'produksi' => (float) ($productionByProduct[$product->id] ?? 0),
                'retur' => 0,
                'penjualan' => 0,
            ];
        }

        $returnMovementKeys = [];
        $saleMovementKeys = [];
        foreach ($periodMovements as $movement) {
            $productId = (int) $movement->product_id;
            if (! isset($summary[$productId])) {
                continue;
            }

            $movementQtyIn = (float) ($movement->qty_in ?? 0);
            $movementQtyOut = (float) ($movement->qty_out ?? 0);
            $referenceKey = $this->movementReferenceKey($movement);

            if (in_array($movement->reference_type, [Refund::class, RefundPembelian::class], true)) {
                $summary[$productId]['retur'] += $movementQtyIn - $movementQtyOut;
                $returnMovementKeys[$referenceKey] = true;
            }

            if ($movement->reference_type === Penjualan::class) {
                $summary[$productId]['penjualan'] += $movementQtyOut;
                $saleMovementKeys[$referenceKey] = true;
            }
        }

        $this->addFallbackSales($summary, $saleMovementKeys, $productIds, $from, $to);
        $this->addFallbackReturns($summary, $returnMovementKeys, $productIds, $from, $to);

        return $summary;
    }

    protected function addFallbackSales(array &$summary, array $movementKeys, $productIds, Carbon $from, Carbon $to): void
    {
        PenjualanItem::query()
            ->with('penjualan')
            ->whereIn('product_id', $productIds)
            ->get()
            ->each(function (PenjualanItem $item) use (&$summary, $movementKeys, $from, $to): void {
                $sale = $item->penjualan;
                if (! $sale || ! in_array($sale->sale_channel, ['warehouse', null], true)) {
                    return;
                }

                $date = $sale->sale_date ?: $sale->created_at;
                if (! $date || ! Carbon::parse($date)->betweenIncluded($from, $to)) {
                    return;
                }

                $movementKey = Penjualan::class.'|'.(int) $sale->id.'|'.(int) $item->product_id;
                if (isset($movementKeys[$movementKey])) {
                    return;
                }

                $summary[$item->product_id]['penjualan'] += (float) ($item->qty ?? 0);
            });
    }

    protected function addFallbackReturns(array &$summary, array $movementKeys, $productIds, Carbon $from, Carbon $to): void
    {
        RefundPembelianItem::query()
            ->with('refundPembelian')
            ->whereIn('product_id', $productIds)
            ->get()
            ->each(function (RefundPembelianItem $item) use (&$summary, $movementKeys, $from, $to): void {
                $refund = $item->refundPembelian;
                if (! $refund || ! $refund->tanggal || ! Carbon::parse($refund->tanggal)->betweenIncluded($from, $to)) {
                    return;
                }

                $movementKey = RefundPembelian::class.'|'.(int) $refund->id.'|'.(int) $item->product_id;
                if (isset($movementKeys[$movementKey])) {
                    return;
                }

                $qty = (float) ($item->qty ?? 0);
                if ($refund->type === 'outlet_ke_gudang') {
                    $summary[$item->product_id]['retur'] += $qty;

                    return;
                }

                if ($refund->isReplacement()) {
                    if ($refund->status === 'complete' && $item->resolution === 'barang') {
                        $summary[$item->product_id]['retur'] += $qty;
                    }

                    return;
                }

                $summary[$item->product_id]['retur'] -= $qty;
            });

        RefundItem::query()
            ->with('refund.penjualan')
            ->whereIn('product_id', $productIds)
            ->get()
            ->each(function (RefundItem $item) use (&$summary, $movementKeys, $from, $to): void {
                $refund = $item->refund;
                if (! $refund || ! $refund->tanggal || ! Carbon::parse($refund->tanggal)->betweenIncluded($from, $to)) {
                    return;
                }

                $movementKey = Refund::class.'|'.(int) $refund->id.'|'.(int) $item->product_id;
                if (isset($movementKeys[$movementKey])) {
                    return;
                }

                if ($refund->status && ! in_array($refund->status, ['approved', 'complete'], true)) {
                    return;
                }

                if ($item->stock_visibility === 'hidden' || $refund->sale_channel === 'branch') {
                    return;
                }

                $summary[$item->product_id]['retur'] += (float) ($item->qty ?? 0);
            });
    }

    protected function movementReferenceKey(StockMovement $movement): string
    {
        return (string) $movement->reference_type.'|'.(int) $movement->reference_id.'|'.(int) $movement->product_id;
    }

    protected function equivalentQuantities(Product $product, float $qty): array
    {
        $bigFactor = (float) ($product->konversi_qty ?: 0);
        $largestFactor = $bigFactor && $product->konversi_qty_terbesar
            ? $bigFactor * (float) $product->konversi_qty_terbesar
            : 0;

        return [
            $this->numericValue($qty),
            $this->numericValue($bigFactor > 0 ? $qty / $bigFactor : 0),
            $this->numericValue($largestFactor > 0 ? $qty / $largestFactor : 0),
        ];
    }

    protected function numericValue(float $value): int|float
    {
        $rounded = round($value, 4);

        return fmod($rounded, 1.0) === 0.0 ? (int) $rounded : $rounded;
    }
}
