<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemBatch;
use App\Models\User;
use App\Services\Excel\ExcelDocumentService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class InventoryService
{
    public function __construct(
        protected ?ExcelDocumentService $excelService = null
    ) {
        $this->excelService ??= app(ExcelDocumentService::class);
    }

    /**
     * Add stock with a specific batch and expiration date.
     */
    public function addStockBatch(
        Item $item,
        int $quantity,
        ?string $expiredDate = null,
        ?string $batchCode = null,
        ?string $notes = null,
        ?User $user = null
    ): ItemBatch {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Jumlah stok masuk harus lebih dari 0.');
        }

        return DB::transaction(function () use ($item, $quantity, $expiredDate, $batchCode, $notes, $user) {
            /** @var Item $lockedItem */
            $lockedItem = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            $prevTotalStock = (int) $lockedItem->stock;
            $newTotalStock = $prevTotalStock + $quantity;

            // Normalize expired date (supports Y-m-d, d/m/Y, d-m-Y, Excel serial, or '-' / 'Tidak ada ED')
            $parsedDate = self::parseFlexibleExpiryDate($expiredDate);

            // Create new batch record
            $batch = ItemBatch::create([
                'item_id' => $lockedItem->id,
                'batch_code' => $batchCode ?: ('LOT-'.Carbon::now()->format('ymd').'-'.str_pad((string) mt_rand(1, 999), 3, '0', STR_PAD_LEFT)),
                'stock' => $quantity,
                'initial_stock' => $quantity,
                'expired_date' => $parsedDate,
                'status' => 'active',
                'notes' => $notes,
            ]);

            // Update item total stock
            $lockedItem->update([
                'stock' => $newTotalStock,
            ]);

            // Record movement
            InventoryMovement::create([
                'item_id' => $lockedItem->id,
                'item_batch_id' => $batch->id,
                'type' => 'in',
                'quantity' => $quantity,
                'previous_stock' => $prevTotalStock,
                'current_stock' => $newTotalStock,
                'reference_type' => 'Restock',
                'reference_id' => $batch->batch_code,
                'notes' => $notes ?: 'Pengadaan stok masuk',
                'user_id' => $user?->id ?? auth()->id(),
            ]);

            return $batch;
        });
    }

    /**
     * Deduct stock using FEFO (First Expired, First Out) principle.
     *
     * @return array<int, array{batch_id: ?int, quantity: int, expired_date: ?string}>
     */
    public function deductStockFefo(
        Item $item,
        int $quantity,
        string $reason = 'Pengurangan stok kasir/tindakan',
        ?string $referenceType = null,
        ?string $referenceId = null,
        ?User $user = null,
        string $movementType = 'out'
    ): array {
        if ($quantity <= 0) {
            return [];
        }

        return DB::transaction(function () use ($item, $quantity, $reason, $referenceType, $referenceId, $user, $movementType) {
            /** @var Item $lockedItem */
            $lockedItem = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($lockedItem->stock < $quantity) {
                throw ValidationException::withMessages([
                    'stock' => "Stok '{$lockedItem->name}' tidak mencukupi. Tersedia: {$lockedItem->stock}, diminta: {$quantity}.",
                ]);
            }

            $prevTotalStock = (int) $lockedItem->stock;
            $newTotalStock = $prevTotalStock - $quantity;

            $today = Carbon::today()->toDateString();

            // Auto-mark expired batches
            ItemBatch::where('item_id', $lockedItem->id)
                ->whereNotNull('expired_date')
                ->where('expired_date', '<', $today)
                ->where('status', 'active')
                ->update(['status' => 'expired']);

            $hasAnyBatches = ItemBatch::where('item_id', $lockedItem->id)->exists();

            // Fetch active batches sorted by earliest expiration date first (strictly non-expired)
            $activeBatches = ItemBatch::where('item_id', $lockedItem->id)
                ->where('stock', '>', 0)
                ->where('status', 'active')
                ->where(function ($q) use ($today) {
                    $q->whereNull('expired_date')
                        ->orWhere('expired_date', '>=', $today);
                })
                ->lockForUpdate()
                ->orderByRaw('expired_date IS NULL, expired_date ASC')
                ->orderBy('id', 'asc')
                ->get();

            if ($hasAnyBatches && $movementType === 'out') {
                $expiredStock = (int) ItemBatch::where('item_id', $lockedItem->id)
                    ->where('stock', '>', 0)
                    ->where('status', 'expired')
                    ->sum('stock');
                $usableStock = (int) $activeBatches->sum('stock');

                if ($expiredStock > 0 && $usableStock < $quantity) {
                    throw ValidationException::withMessages([
                        'stock' => "Stok layak pakai '{$lockedItem->name}' tidak mencukupi (Layak pakai: {$usableStock}, Kadaluarsa: {$expiredStock}, diminta: {$quantity}).",
                    ]);
                }
            }

            $remainingToDeduct = $quantity;
            $deductions = [];

            foreach ($activeBatches as $batch) {
                if ($remainingToDeduct <= 0) {
                    break;
                }

                $availableInBatch = $batch->stock;
                $deductFromBatch = min($availableInBatch, $remainingToDeduct);

                $batch->decrement('stock', $deductFromBatch);
                if ($batch->fresh()->stock <= 0) {
                    $batch->update(['status' => $movementType === 'expired_waste' ? 'expired' : 'depleted']);
                }

                $remainingToDeduct -= $deductFromBatch;

                $deductions[] = [
                    'batch_id' => $batch->id,
                    'batch_code' => $batch->batch_code,
                    'quantity' => $deductFromBatch,
                    'expired_date' => $batch->formatted_expired_date,
                ];

                // Record movement per batch
                InventoryMovement::create([
                    'item_id' => $lockedItem->id,
                    'item_batch_id' => $batch->id,
                    'type' => $movementType,
                    'quantity' => $deductFromBatch,
                    'previous_stock' => $prevTotalStock,
                    'current_stock' => $newTotalStock,
                    'reference_type' => $referenceType ?: 'Usage',
                    'reference_id' => $referenceId,
                    'notes' => $reason.' (Batch: '.($batch->batch_code ?? '#'.$batch->id).', ED: '.$batch->formatted_expired_date.')',
                    'user_id' => $user?->id ?? auth()->id(),
                ]);
            }

            // Fallback if legacy item has stock but no batches registered yet
            if ($remainingToDeduct > 0) {
                InventoryMovement::create([
                    'item_id' => $lockedItem->id,
                    'item_batch_id' => null,
                    'type' => $movementType,
                    'quantity' => $remainingToDeduct,
                    'previous_stock' => $prevTotalStock,
                    'current_stock' => $newTotalStock,
                    'reference_type' => $referenceType ?: 'Usage',
                    'reference_id' => $referenceId,
                    'notes' => $reason.' (Tanpa Batch)',
                    'user_id' => $user?->id ?? auth()->id(),
                ]);
            }

            $lockedItem->update(['stock' => $newTotalStock]);

            return $deductions;
        });
    }

    /**
     * Restore stock to batches when an order is refunded.
     */
    public function restoreStockRefund(
        Item $item,
        int $quantity,
        string $orderCode,
        ?User $user = null
    ): void {
        if ($quantity <= 0) {
            return;
        }

        DB::transaction(function () use ($item, $quantity, $orderCode, $user) {
            /** @var Item $lockedItem */
            $lockedItem = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            $prevTotalStock = (int) $lockedItem->stock;
            $newTotalStock = $prevTotalStock + $quantity;

            // Find latest active batch or fallback to any non-expired batch
            $targetBatch = ItemBatch::where('item_id', $lockedItem->id)
                ->where('status', '!=', 'expired')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($targetBatch) {
                $targetBatch->increment('stock', $quantity);
                if ($targetBatch->status === 'depleted') {
                    $targetBatch->update(['status' => 'active']);
                }
            } else {
                // If no batch exists, create a return batch
                $targetBatch = ItemBatch::create([
                    'item_id' => $lockedItem->id,
                    'batch_code' => 'RET-'.Carbon::now()->format('ymd').'-'.str_pad((string) mt_rand(1, 999), 3, '0', STR_PAD_LEFT),
                    'stock' => $quantity,
                    'initial_stock' => $quantity,
                    'status' => 'active',
                    'notes' => "Pengembalian refund order {$orderCode}",
                ]);
            }

            $lockedItem->update(['stock' => $newTotalStock]);

            InventoryMovement::create([
                'item_id' => $lockedItem->id,
                'item_batch_id' => $targetBatch?->id,
                'type' => 'in',
                'quantity' => $quantity,
                'previous_stock' => $prevTotalStock,
                'current_stock' => $newTotalStock,
                'reference_type' => 'RefundReversal',
                'reference_id' => $orderCode,
                'notes' => "Pengembalian stok dari refund order {$orderCode}",
                'user_id' => $user?->id ?? auth()->id(),
            ]);
        });
    }

    /**
     * Record damaged or expired wastage.
     */
    public function recordWastage(
        Item $item,
        ?int $batchId,
        int $quantity,
        string $type, // 'damaged' or 'expired_waste'
        string $reason,
        ?User $user = null
    ): InventoryMovement {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Jumlah barang rusak/kadaluarsa harus lebih dari 0.');
        }

        return DB::transaction(function () use ($item, $batchId, $quantity, $type, $reason, $user) {
            /** @var Item $lockedItem */
            $lockedItem = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            if ($lockedItem->stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah yang dicatat ({$quantity}) melebihi sisa stok ({$lockedItem->stock}).",
                ]);
            }

            $prevTotalStock = (int) $lockedItem->stock;
            $newTotalStock = $prevTotalStock - $quantity;

            /** @var ItemBatch|null $batch */
            $batch = null;
            if ($batchId) {
                $batch = ItemBatch::whereKey($batchId)->where('item_id', $lockedItem->id)->lockForUpdate()->first();
                if ($batch) {
                    if ($batch->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'quantity' => "Stok batch ini ({$batch->stock}) tidak mencukupi untuk pengurangan {$quantity}.",
                        ]);
                    }
                    $batch->decrement('stock', $quantity);
                    if ($batch->fresh()->stock <= 0) {
                        $batch->update(['status' => $type === 'expired_waste' ? 'expired' : 'depleted']);
                    }
                }
            } else {
                // If no specific batch, deduct FEFO with specific wastage movement type
                $this->deductStockFefo($lockedItem, $quantity, $reason, 'Wastage', null, $user, $type);

                return InventoryMovement::where('item_id', $lockedItem->id)->latest()->first();
            }

            $lockedItem->update(['stock' => $newTotalStock]);

            return InventoryMovement::create([
                'item_id' => $lockedItem->id,
                'item_batch_id' => $batch?->id,
                'type' => $type,
                'quantity' => $quantity,
                'previous_stock' => $prevTotalStock,
                'current_stock' => $newTotalStock,
                'reference_type' => 'Wastage',
                'reference_id' => $batch?->batch_code,
                'notes' => $reason,
                'user_id' => $user?->id ?? auth()->id(),
            ]);
        });
    }

    /**
     * Daftar opsi pengurutan standar pada laporan Stok & Inventaris.
     *
     * @return array<string, string>
     */
    public static function sortOptions(): array
    {
        return [
            'newest' => 'Terbaru',
            'oldest' => 'Terlama',
            'name_asc' => 'Nama A–Z',
            'name_desc' => 'Nama Z–A',
            'stock_asc' => 'Stok terendah',
            'stock_desc' => 'Stok terbanyak',
            'ed_nearest' => 'ED terdekat',
            'price_asc' => 'Harga terendah',
            'price_desc' => 'Harga tertinggi',
        ];
    }

    /**
     * Validasi nilai parameter urutan agar selalu aman dengan default 'newest'.
     */
    public static function resolveSortOption(?string $sort): string
    {
        $candidate = (string) ($sort ?? '');

        return array_key_exists($candidate, self::sortOptions()) ? $candidate : 'newest';
    }

    /**
     * Generate structured inventory summary matching the clinic's Excel format.
     */
    public function getInventoryReportData(array $filters = []): array
    {
        $typeFilter = $filters['type'] ?? 'all'; // 'all', 'retail', 'treatment_material', 'operational'
        $statusFilter = $filters['status'] ?? 'all'; // 'all', 'normal', 'expiring_soon', 'expired', 'low_stock'
        $search = $filters['search'] ?? null;
        $sort = self::resolveSortOption($filters['sort'] ?? null);

        $query = Item::query()
            ->where('type', 'product')
            ->with(['activeBatches', 'category']);

        if ($typeFilter !== 'all') {
            $query->where('inventory_type', $typeFilter);
        }

        if (! empty($search)) {
            $query->where('name', 'like', "%{$search}%");
        }

        $categoryId = $filters['category_id'] ?? null;
        if (! empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        $items = $query->orderBy('inventory_type')->orderBy('name')->get();

        $rows = [];
        $today = Carbon::today();

        $totalItemsCount = $items->count();
        $totalPhysicalStock = 0;
        $expiringSoonCount = 0;
        $expiredCount = 0;
        $lowStockCount = 0;
        $todayMovementTotals = collect();

        if ($items->isNotEmpty()) {
            $todayMovementTotals = InventoryMovement::query()
                ->select('item_id', 'type')
                ->selectRaw('SUM(quantity) as quantity')
                ->whereIn('item_id', $items->modelKeys())
                ->whereDate('created_at', $today)
                ->groupBy('item_id', 'type')
                ->get()
                ->groupBy('item_id');
        }

        foreach ($items as $item) {
            $currentStock = (int) $item->stock;
            $totalPhysicalStock += $currentStock;

            $activeBatches = $item->activeBatches;
            $earliestBatch = $activeBatches->first(fn (ItemBatch $b): bool => ! $b->isExpired()) ?? $activeBatches->first();
            $earliestUsableBatch = $activeBatches->first(fn (ItemBatch $b): bool => ! $b->isExpired());
            $fefoRecommendation = null;

            if ($earliestUsableBatch) {
                $unitLabel = $item->unit ?: 'Pcs';
                $expirationDisplay = $earliestUsableBatch->expired_date
                    ? $earliestUsableBatch->formatted_expired_date
                    : 'Tidak ada ED';

                $fefoRecommendation = [
                    'batch_id' => $earliestUsableBatch->id,
                    'batch_code' => $earliestUsableBatch->batch_code,
                    'stock' => (int) $earliestUsableBatch->stock,
                    'expired_date' => $expirationDisplay,
                    'text' => "Prioritas FEFO: Batch {$earliestUsableBatch->batch_code} (Exp: {$expirationDisplay}) - Sisa {$earliestUsableBatch->stock} {$unitLabel}",
                ];
            }

            $isExpired = false;
            $isExpiringSoon = false;
            $isLowStock = $currentStock <= (int) ($item->min_stock_alert ?: 5);

            if ($isLowStock) {
                $lowStockCount++;
            }

            // Check expiry condition across active batches
            foreach ($activeBatches as $b) {
                if ($b->isExpired()) {
                    $isExpired = true;
                    $expiredCount++;
                    break;
                } elseif ($b->isExpiringSoon(90)) {
                    $isExpiringSoon = true;
                }
            }

            if (! $isExpired && $isExpiringSoon) {
                $expiringSoonCount++;
            }

            // Status filter check
            if ($statusFilter === 'expired' && ! $isExpired) {
                continue;
            }
            if ($statusFilter === 'expiring_soon' && (! $isExpiringSoon || $isExpired)) {
                continue;
            }
            if ($statusFilter === 'low_stock' && ! $isLowStock) {
                continue;
            }
            if ($statusFilter === 'normal' && ($isExpired || $isExpiringSoon || $isLowStock)) {
                continue;
            }

            $todayMovements = $todayMovementTotals->get($item->id, collect())->keyBy('type');
            $masuk = (int) ($todayMovements->get('in')->quantity ?? 0);
            $keluar = (int) ($todayMovements->get('out')->quantity ?? 0);
            $rusak = (int) ($todayMovements->get('damaged')->quantity ?? 0)
                + (int) ($todayMovements->get('expired_waste')->quantity ?? 0);
            $stokAwal = $currentStock - $masuk + $keluar + $rusak;

            $earliestActiveBatch = $activeBatches->first();

            $rows[] = [
                'id' => $item->id,
                'name' => $item->name,
                'category_id' => $item->category_id,
                'category_name' => $item->category?->name ?: '',
                'inventory_type' => $item->inventory_type ?: 'retail',
                'inventory_type_label' => $item->inventory_type_label,
                'unit' => $item->unit ?: 'Pcs',
                'price' => (float) $item->normal_price,
                'stok_awal' => max(0, $stokAwal),
                'masuk' => $masuk,
                'keluar' => $keluar,
                'rusak' => $rusak,
                'stok_akhir' => $currentStock,
                'created_at_ts' => $item->created_at?->timestamp ?? 0,
                'earliest_ed_ts' => $earliestActiveBatch?->expired_date?->timestamp,
                'earliest_batch' => $earliestBatch,
                'expired_date_display' => $earliestBatch ? $earliestBatch->formatted_expired_date : ($item->isOperational() ? 'Tidak ada ED' : '-'),
                'is_expired' => $isExpired,
                'is_expiring_soon' => $isExpiringSoon,
                'is_low_stock' => $isLowStock,
                'active_batches_count' => $activeBatches->count(),
                'active_batches' => $activeBatches,
                'fefo_recommendation' => $fefoRecommendation,
                'keterangan' => $earliestBatch?->notes ?? ($item->isOperational() ? 'Operasional Klinik' : ''),
            ];
        }

        $this->sortInventoryRows($rows, $sort);

        return [
            'rows' => $rows,
            'stats' => [
                'total_items' => $totalItemsCount,
                'total_stock' => $totalPhysicalStock,
                'expiring_soon' => $expiringSoonCount,
                'expired' => $expiredCount,
                'low_stock' => $lowStockCount,
            ],
        ];
    }

    /**
     * Urutkan baris laporan inventaris secara konsisten dengan sorting UI client-side.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    protected function sortInventoryRows(array &$rows, string $sort): void
    {
        usort($rows, function (array $a, array $b) use ($sort): int {
            $cmpNameAsc = static fn (): int => strnatcasecmp((string) $a['name'], (string) $b['name']) ?: ($a['id'] <=> $b['id']);

            return match ($sort) {
                'oldest' => [$a['created_at_ts'], $a['id']] <=> [$b['created_at_ts'], $b['id']],
                'name_asc' => $cmpNameAsc(),
                'name_desc' => strnatcasecmp((string) $b['name'], (string) $a['name']) ?: ($a['id'] <=> $b['id']),
                'stock_asc' => ($a['stok_akhir'] <=> $b['stok_akhir']) ?: $cmpNameAsc(),
                'stock_desc' => ($b['stok_akhir'] <=> $a['stok_akhir']) ?: $cmpNameAsc(),
                'ed_nearest' => (($a['earliest_ed_ts'] ?? PHP_INT_MAX) <=> ($b['earliest_ed_ts'] ?? PHP_INT_MAX)) ?: $cmpNameAsc(),
                'price_asc' => ($a['price'] <=> $b['price']) ?: $cmpNameAsc(),
                'price_desc' => ($b['price'] <=> $a['price']) ?: $cmpNameAsc(),
                default => [$b['created_at_ts'], $b['id']] <=> [$a['created_at_ts'], $a['id']],
            };
        });
    }

    /**
     * Export inventory report to a fully formatted, branded Excel spreadsheet (.xlsx).
     */
    public function exportToExcel(array $filters = []): Spreadsheet
    {
        $data = $this->getInventoryReportData($filters);
        $spreadsheet = $this->excelService->createSpreadsheet('Laporan Stok Inventaris FEFO', 'Stok Inventaris');
        $sheet = $spreadsheet->getActiveSheet();

        $sortLabel = self::sortOptions()[self::resolveSortOption($filters['sort'] ?? null)] ?? 'Terbaru';
        $subtitle = 'Filter: '.ucfirst($filters['type'] ?? 'Semua').' | Status: '.ucfirst($filters['status'] ?? 'Semua').' | Urutan: '.$sortLabel;
        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'LAPORAN AUDIT TOTAL STOK BARANG & FEFO',
            'Kondisi Fisik Per '.Carbon::now()->translatedFormat('d F Y, H:i').' WIB',
            15,
            $subtitle
        );

        // Header Table
        $columns = [
            'No',
            'Nama Barang / Produk',
            'Kategori',
            'Tipe Inventaris',
            'Satuan',
            'Harga Satuan',
            'Stok Awal',
            'Masuk',
            'Keluar',
            'Rusak / Buang',
            'Stok Fisik',
            'Status Stok',
            'Batch FEFO Terdekat',
            'Expired Date',
            'Keterangan',
        ];

        foreach ($columns as $idx => $colName) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $colName);
        }
        $this->excelService->styleHeaderRow($sheet, $headerRow, count($columns));

        $dataStartRow = $headerRow + 1;
        $currentRow = $dataStartRow;

        if (empty($data['rows'])) {
            $sheet->setCellValue("A{$currentRow}", 'Tidak ada data barang yang sesuai dengan kriteria filter.');
            $sheet->mergeCells("A{$currentRow}:O{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(24);
            $this->excelService->autoFitColumns($sheet, count($columns));

            return $spreadsheet;
        }

        foreach ($data['rows'] as $idx => $row) {
            $statusLabel = 'Normal';
            if ($row['is_expired']) {
                $statusLabel = 'KADALUARSA';
            } elseif ($row['is_expiring_soon']) {
                $statusLabel = 'Mendekati ED';
            } elseif ($row['is_low_stock']) {
                $statusLabel = 'Stok Menipis';
            }

            $sheet->setCellValue("A{$currentRow}", $idx + 1);
            $sheet->setCellValue("B{$currentRow}", $row['name']);
            $sheet->setCellValue("C{$currentRow}", $row['category_name'] ?: 'Umum');
            $sheet->setCellValue("D{$currentRow}", $row['inventory_type_label']);
            $sheet->setCellValue("E{$currentRow}", $row['unit']);
            $sheet->setCellValue("F{$currentRow}", (float) $row['price']);
            $sheet->setCellValue("G{$currentRow}", (int) $row['stok_awal']);
            $sheet->setCellValue("H{$currentRow}", (int) $row['masuk']);
            $sheet->setCellValue("I{$currentRow}", (int) $row['keluar']);
            $sheet->setCellValue("J{$currentRow}", (int) $row['rusak']);
            $sheet->setCellValue("K{$currentRow}", (int) $row['stok_akhir']);
            $sheet->setCellValue("L{$currentRow}", $statusLabel);
            $sheet->setCellValue("M{$currentRow}", $row['earliest_batch']?->batch_code ?? '-');
            $sheet->setCellValue("N{$currentRow}", $row['expired_date_display']);
            $sheet->setCellValue("O{$currentRow}", $row['keterangan'] ?: '-');

            $currentRow++;
        }

        $dataEndRow = $currentRow - 1;

        // Apply formatting & alignments
        $this->excelService->styleDataRows(
            $sheet,
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [
                6 => ExcelDocumentService::FORMAT_CURRENCY,
                7 => ExcelDocumentService::FORMAT_INTEGER,
                8 => ExcelDocumentService::FORMAT_INTEGER,
                9 => ExcelDocumentService::FORMAT_INTEGER,
                10 => ExcelDocumentService::FORMAT_INTEGER,
                11 => ExcelDocumentService::FORMAT_INTEGER,
            ],
            [
                1 => Alignment::HORIZONTAL_CENTER,
                3 => Alignment::HORIZONTAL_LEFT,
                4 => Alignment::HORIZONTAL_CENTER,
                5 => Alignment::HORIZONTAL_CENTER,
                6 => Alignment::HORIZONTAL_RIGHT,
                7 => Alignment::HORIZONTAL_RIGHT,
                8 => Alignment::HORIZONTAL_RIGHT,
                9 => Alignment::HORIZONTAL_RIGHT,
                10 => Alignment::HORIZONTAL_RIGHT,
                11 => Alignment::HORIZONTAL_RIGHT,
                12 => Alignment::HORIZONTAL_CENTER,
                13 => Alignment::HORIZONTAL_CENTER,
                14 => Alignment::HORIZONTAL_CENTER,
            ]
        );

        // Add Total Summary Row at bottom
        $this->excelService->addTotalRow(
            $sheet,
            $currentRow,
            1,
            6,
            'TOTAL KUANTITAS FISIK',
            [7, 8, 9, 10, 11],
            $dataStartRow,
            $dataEndRow,
            count($columns),
            [
                7 => ExcelDocumentService::FORMAT_INTEGER,
                8 => ExcelDocumentService::FORMAT_INTEGER,
                9 => ExcelDocumentService::FORMAT_INTEGER,
                10 => ExcelDocumentService::FORMAT_INTEGER,
                11 => ExcelDocumentService::FORMAT_INTEGER,
            ]
        );

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 6,
            2 => 32,
            3 => 18,
            4 => 16,
            5 => 10,
            6 => 16,
            7 => 12,
            8 => 12,
            9 => 12,
            10 => 14,
            11 => 14,
            12 => 15,
            13 => 20,
            14 => 15,
            15 => 24,
        ]);

        return $spreadsheet;
    }

    /**
     * Export inventory report to standard CSV (with UTF-8 BOM).
     */
    public function exportToCsv(array $filters = []): string
    {
        $data = $this->getInventoryReportData($filters);
        $output = fopen('php://temp', 'r+');

        // Header matching clinic's Excel
        fputcsv($output, ['No', 'Nama Produk', 'Tipe Barang', 'Satuan', 'Harga', 'Stok Awal', 'Masuk', 'Keluar', 'Rusak', 'Stok Akhir', 'Expired Date', 'Keterangan']);

        $no = 1;
        foreach ($data['rows'] as $row) {
            fputcsv($output, [
                $no++,
                $row['name'],
                $row['inventory_type_label'],
                $row['unit'],
                $row['price'] > 0 ? $row['price'] : '-',
                $row['stok_awal'],
                $row['masuk'] > 0 ? $row['masuk'] : '',
                $row['keluar'] > 0 ? $row['keluar'] : '',
                $row['rusak'] > 0 ? $row['rusak'] : '',
                $row['stok_akhir'],
                $row['expired_date_display'],
                $row['keterangan'],
            ]);
        }

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        return "\xEF\xBB\xBF".($csvContent ?: '');
    }

    /**
     * Parse flexible expiry date inputs from UI forms, CSV, or native Excel sheets.
     * Supports Excel numeric date serials, YYYY-MM-DD, DD/MM/YYYY, DD-MM-YYYY, and empty placeholders.
     */
    public static function parseFlexibleExpiryDate(mixed $raw, bool &$isInvalid = false): ?string
    {
        $isInvalid = false;

        if ($raw === null) {
            return null;
        }

        if ($raw instanceof \DateTimeInterface) {
            return Carbon::instance($raw)->toDateString();
        }

        if (is_int($raw) || is_float($raw)) {
            if ($raw > 1000 && $raw < 2958466) {
                try {
                    return ExcelDate::excelToDateTimeObject((float) $raw)->format('Y-m-d');
                } catch (\Throwable) {
                    $isInvalid = true;

                    return null;
                }
            }

            $isInvalid = true;

            return null;
        }

        $text = trim((string) $raw);
        $lower = mb_strtolower($text);

        if ($text === '' || in_array($lower, ['-', 'tidak ada ed', 'tanpa ed', 'no ed', 'none', 'n/a', 'null'], true)) {
            return null;
        }

        // Numeric string (Excel serial number formatted as text/value)
        if (is_numeric($text)) {
            $serial = (float) $text;
            if ($serial > 1000 && $serial < 2958466) {
                try {
                    return ExcelDate::excelToDateTimeObject($serial)->format('Y-m-d');
                } catch (\Throwable) {
                    $isInvalid = true;

                    return null;
                }
            }

            $isInvalid = true;

            return null;
        }

        // Strip trailing time part if present (e.g. "2027-05-20 00:00:00" or "20/05/2027 00:00")
        $datePart = preg_replace('/\s+\d{1,2}:\d{2}(?::\d{2})?$/', '', $text) ?? $text;

        // ISO: YYYY-MM-DD or YYYY/MM/DD
        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $datePart, $m)) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }

            $isInvalid = true;

            return null;
        }

        // Indonesian DD/MM/YYYY or DD-MM-YYYY (with fallback for US MM/DD/YYYY when middle > 12)
        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{2,4})$/', $datePart, $m)) {
            $p1 = (int) $m[1];
            $p2 = (int) $m[2];
            $yearRaw = (int) $m[3];
            $year = strlen($m[3]) === 2 ? (2000 + $yearRaw) : $yearRaw;

            $day = $p1;
            $month = $p2;
            if ($p2 > 12 && $p1 >= 1 && $p1 <= 12) {
                $month = $p1;
                $day = $p2;
            }

            if ($year >= 1900 && $year <= 2199 && checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }

            $isInvalid = true;

            return null;
        }

        // Normalize common Indonesian month names before Carbon fallback
        $indoMonths = [
            'januari' => 'January', 'februari' => 'February', 'maret' => 'March',
            'april' => 'April', 'mei' => 'May', 'juni' => 'June',
            'juli' => 'July', 'agustus' => 'August', 'september' => 'September',
            'oktober' => 'October', 'nopember' => 'November', 'november' => 'November',
            'desember' => 'December', 'agu' => 'Aug', 'okt' => 'Oct', 'des' => 'Dec',
        ];
        $normalized = str_ireplace(array_keys($indoMonths), array_values($indoMonths), $datePart);

        try {
            return Carbon::parse($normalized)->toDateString();
        } catch (\Throwable) {
            $isInvalid = true;

            return null;
        }
    }

    /**
     * Generate an official clinic Excel (.xlsx) import template with guide & validation hints.
     */
    public function generateImportTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = $this->excelService->createSpreadsheet('Template Import Stok FEFO');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Import');

        $columns = [
            'No',
            'Nama Produk / Barang',
            'Klasifikasi Barang',
            'Kategori',
            'Satuan',
            'Harga Satuan',
            'Stok Masuk',
            'Expired Date',
            'Keterangan',
        ];

        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'Template Import Data Inventaris & Stok FEFO',
            'Format Resmi Import Excel (.xlsx)',
            count($columns),
            'Isi data mulai baris ke-7 (lihat sheet "Panduan & Contoh" untuk daftar klasifikasi & format tanggal)'
        );

        foreach ($columns as $idx => $colName) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $colName);
        }
        $this->excelService->styleHeaderRow($sheet, $headerRow, count($columns));

        $startRow = $headerRow + 1;
        $endRow = $startRow + 24; // 25 ready-to-fill blank styled rows

        for ($r = $startRow; $r <= $endRow; $r++) {
            $sheet->setCellValue("A{$r}", $r - $startRow + 1);
            $sheet->getRowDimension($r)->setRowHeight(21);
        }

        $sheet->getStyle("A{$startRow}:I{$endRow}")->applyFromArray([
            'font' => [
                'size' => 9,
                'name' => 'Arial',
                'color' => ['argb' => 'FF1F2937'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFD1D5DB'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getStyle("A{$startRow}:A{$endRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E{$startRow}:E{$endRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("F{$startRow}:F{$endRow}")->getNumberFormat()->setFormatCode(ExcelDocumentService::FORMAT_CURRENCY);
        $sheet->getStyle("G{$startRow}:G{$endRow}")->getNumberFormat()->setFormatCode(ExcelDocumentService::FORMAT_INTEGER);
        $sheet->getStyle("H{$startRow}:H{$endRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle("H{$startRow}:H{$endRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->freezePane("A{$startRow}");

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 6,
            2 => 34,
            3 => 26,
            4 => 22,
            5 => 12,
            6 => 16,
            7 => 14,
            8 => 18,
            9 => 32,
        ]);

        // Add Sheet 2: Panduan & Contoh Pengisian
        $guideSheet = $spreadsheet->createSheet();
        $guideSheet->setTitle('Panduan & Contoh');
        $guideHeaderRow = $this->excelService->addClinicHeader(
            $guideSheet,
            'Panduan Pengisian Template Import Inventaris',
            'Petunjuk Kolom & Contoh Baris Valid',
            9,
            'Lembar ini hanya panduan (tidak ikut diimpor otomatis). Salin contoh ke sheet "Template Import" bila perlu.'
        );

        foreach ($columns as $idx => $colName) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $guideSheet->setCellValue("{$colLetter}{$guideHeaderRow}", $colName);
        }
        $this->excelService->styleHeaderRow($guideSheet, $guideHeaderRow, count($columns));

        $samples = [
            [1, 'Serum Brightening Glow 30ml', 'Produk Skincare (Retail)', 'Serum & Essence', 'Pcs', 185000, 12, '2027-12-31', 'Produk skincare dijual di kasir'],
            [2, 'Dermaheal SB Skin Brightening', 'Bahan Treatment Medis', '', 'Ampul', 0, 10, '20/05/2027', 'Bahan tindakan medis ruang dokter'],
            [3, 'Sarung Tangan Nitril Size M', 'Alat Operasional (BHP)', '', 'Kotak', 0, 5, '-', 'Alat BHP operasional tanpa tanggal ED'],
        ];

        $rowCursor = $guideHeaderRow + 1;
        foreach ($samples as $sample) {
            foreach ($sample as $cIdx => $val) {
                $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                $guideSheet->setCellValue("{$colLetter}{$rowCursor}", $val);
            }
            $rowCursor++;
        }

        $this->excelService->styleDataRows($guideSheet, $guideHeaderRow + 1, $rowCursor - 1, count($columns), [
            6 => ExcelDocumentService::FORMAT_CURRENCY,
            7 => ExcelDocumentService::FORMAT_INTEGER,
        ], [
            1 => Alignment::HORIZONTAL_CENTER,
            5 => Alignment::HORIZONTAL_CENTER,
            6 => Alignment::HORIZONTAL_RIGHT,
            7 => Alignment::HORIZONTAL_RIGHT,
            8 => Alignment::HORIZONTAL_CENTER,
        ]);

        $noteStart = $rowCursor + 1;
        $notes = [
            ['Keterangan Kolom Wajib & Opsional:', ''],
            ['Nama Produk / Barang', 'Wajib diisi. Jika nama produk sudah ada di database, sistem menambahkan kloter stok masuk baru tanpa menggandakan produk.'],
            ['Klasifikasi Barang', 'Isi salah satu: "Produk Skincare (Retail)", "Bahan Treatment Medis", atau "Alat Operasional (BHP)". Jika kosong pada produk lama, klasifikasi lama dipertahankan.'],
            ['Kategori', 'Opsional (khusus Produk Skincare Retail, misal: "Serum & Essence", "Sunscreen & Protection"). Sistem mencocokkan nama kategori secara otomatis.'],
            ['Satuan', 'Contoh: Pcs, Botol, Tube, Jar, Ampul, Vial, Syringe, Kotak, Box, Pack, Roll, Pouch.'],
            ['Harga Satuan', 'Angka harga jual satuan (tanpa Rp/titik pun diterima). Wajib > 0 untuk produk skincare retail baru.'],
            ['Stok Masuk', 'Jumlah stok fisik masuk pada batch ini (angka >= 0).'],
            ['Expired Date', 'Boleh kosong atau "-" jika tanpa ED. Mendukung format tanggal Excel, YYYY-MM-DD (2027-12-31), maupun DD/MM/YYYY (20/05/2027).'],
            ['Keterangan', 'Catatan masuk barang / nomor faktur supplier (opsional).'],
        ];

        foreach ($notes as $idx => [$label, $desc]) {
            $r = $noteStart + $idx;
            $guideSheet->setCellValue("A{$r}", $label);
            $guideSheet->mergeCells("A{$r}:C{$r}");
            $guideSheet->setCellValue("D{$r}", $desc);
            $guideSheet->mergeCells("D{$r}:I{$r}");
            if ($idx === 0) {
                $guideSheet->getStyle("A{$r}:I{$r}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 9.5, 'color' => ['argb' => ExcelDocumentService::COLOR_PRIMARY]],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => ExcelDocumentService::COLOR_TOTAL_BG]],
                ]);
            } else {
                $guideSheet->getStyle("A{$r}")->getFont()->setBold(true)->setSize(8.5);
                $guideSheet->getStyle("D{$r}")->getFont()->setSize(8.5);
                $guideSheet->getStyle("D{$r}")->getAlignment()->setWrapText(true);
            }
            $guideSheet->getRowDimension($r)->setRowHeight($idx === 0 ? 22 : 24);
        }

        $this->excelService->autoFitColumns($guideSheet, count($columns), [
            1 => 6,
            2 => 34,
            3 => 26,
            4 => 22,
            5 => 12,
            6 => 16,
            7 => 14,
            8 => 18,
            9 => 32,
        ]);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }
}
