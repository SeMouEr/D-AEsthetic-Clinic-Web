<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemBatch;
use App\Services\Excel\ExcelDocumentService;
use App\Services\ImageOptimizerService;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminInventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected ?ExcelDocumentService $excelService = null,
        protected ?ImageOptimizerService $imageOptimizer = null
    ) {
        $this->excelService ??= app(ExcelDocumentService::class);
        $this->imageOptimizer ??= app(ImageOptimizerService::class);
    }

    /**
     * Display comprehensive clinic inventory report matching Excel format.
     */
    public function index(Request $request): View
    {
        $type = $request->query('type', 'all');
        $status = $request->query('status', 'all');
        $search = $request->query('search');
        $categoryId = $request->query('category_id');
        $sort = InventoryService::resolveSortOption($request->query('sort'));

        $report = $this->inventoryService->getInventoryReportData([
            'type' => $type,
            'status' => $status,
            'search' => $search,
            'category_id' => $categoryId,
            'sort' => $sort,
        ]);

        $items = Item::where('type', 'product')->orderBy('name')->get(['id', 'name', 'unit', 'stock', 'inventory_type']);
        $categories = Category::whereIn('type', ['inventory', 'product'])->orderBy('name')->get(['id', 'name', 'type']);

        return view('pages.admin.inventory.index', [
            'rows' => $report['rows'],
            'stats' => $report['stats'],
            'items' => $items,
            'categories' => $categories,
            'currentType' => $type,
            'currentStatus' => $status,
            'currentCategory' => $categoryId,
            'currentSort' => $sort,
            'sortOptions' => InventoryService::sortOptions(),
            'search' => $search,
        ]);
    }

    /**
     * Record restock / incoming batch.
     */
    public function storeStock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'expired_date' => ['nullable', 'date'],
            'batch_code' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'item_id.required' => 'Pilih barang yang akan ditambah stoknya.',
            'quantity.min' => 'Jumlah stok masuk minimal 1.',
        ]);

        $item = Item::findOrFail($validated['item_id']);

        $batch = $this->inventoryService->addStockBatch(
            $item,
            (int) $validated['quantity'],
            $validated['expired_date'] ?? null,
            $validated['batch_code'] ?? null,
            $validated['notes'] ?? null,
            auth()->user()
        );

        AuditLog::record(
            action: 'RESTOCK_INVENTORY',
            module: 'Inventory',
            recordId: (string) $batch->id,
            newValues: $validated,
            description: "Staf mencatat stok masuk {$validated['quantity']} {$item->unit} untuk {$item->name} (ED: {$batch->formatted_expired_date})."
        );

        $expiryInfo = $batch->expired_date ? 'ED '.$batch->formatted_expired_date : 'tanpa tanggal ED';

        return redirect()->route('admin.inventory')->with('success', "Stok masuk sebanyak {$validated['quantity']} {$item->unit} untuk '{$item->name}' ({$expiryInfo}) berhasil dicatat.");
    }

    /**
     * Record damaged or expired wastage.
     */
    public function storeWastage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'item_batch_id' => ['nullable', 'exists:item_batches,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'type' => ['required', 'in:damaged,expired_waste'],
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'item_id.required' => 'Pilih barang yang mengalami kerusakan/kadaluarsa.',
            'reason.required' => 'Tuliskan alasan kerusakan atau pembuangan barang.',
        ]);

        $item = Item::findOrFail($validated['item_id']);

        $this->inventoryService->recordWastage(
            $item,
            ! empty($validated['item_batch_id']) ? (int) $validated['item_batch_id'] : null,
            (int) $validated['quantity'],
            $validated['type'],
            $validated['reason'],
            auth()->user()
        );

        $typeLabel = $validated['type'] === 'expired_waste' ? 'kadaluarsa' : 'rusak';

        AuditLog::record(
            action: 'RECORD_WASTAGE',
            module: 'Inventory',
            recordId: (string) $item->id,
            newValues: $validated,
            description: "Staf mencatat {$validated['quantity']} {$item->unit} {$item->name} sebagai {$typeLabel}: {$validated['reason']}"
        );

        return redirect()->route('admin.inventory')->with('success', "Pencatatan {$validated['quantity']} {$item->unit} {$typeLabel} untuk '{$item->name}' berhasil disimpan.");
    }

    /**
     * Quick create new inventory item (Retail, Treatment Material, or Operational).
     */
    public function storeItem(Request $request): RedirectResponse
    {
        $isRetail = $request->input('inventory_type') === 'retail';

        foreach (['normal_price', 'promo_price'] as $field) {
            if ($request->filled($field)) {
                $request->merge([$field => Item::sanitizeCurrencyInput($request->input($field))]);
            }
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'inventory_type' => ['required', 'in:retail,treatment_material,operational'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'unit' => ['required', 'string', 'max:50'],
            'normal_price' => $isRetail ? ['required', 'numeric', 'min:0'] : ['nullable', 'numeric', 'min:0'],
            'initial_stock' => ['required', 'integer', 'min:1'],
            'expired_date' => ['nullable', 'date'],
            'min_stock_alert' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];

        if ($isRetail) {
            $rules = array_merge($rules, [
                'promo_price' => ['nullable', 'numeric', 'min:0', 'lt:normal_price'],
                'promo_start' => ['nullable', 'date'],
                'promo_end' => ['nullable', 'date', 'after_or_equal:promo_start'],
                'size' => ['nullable', 'string', 'max:50'],
                'description' => ['nullable', 'string'],
                'benefits' => ['nullable'],
                'image_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
                'status' => ['nullable', 'in:active,draft,archived'],
                'is_featured' => ['nullable', 'boolean'],
            ]);
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama barang wajib diisi.',
            'unit.required' => 'Satuan barang (Ampul, Syringe, Vial, Pcs, dll) wajib diisi.',
            'normal_price.required' => 'Harga normal wajib diisi untuk Produk Skincare (Retail).',
            'promo_price.lt' => 'Harga promo harus lebih rendah dari harga normal.',
            'promo_end.after_or_equal' => 'Tanggal akhir promo harus sama atau setelah tanggal mulai promo.',
            'initial_stock.required' => 'Stok awal fisik wajib diisi minimal 1.',
            'initial_stock.min' => 'Stok awal fisik minimal 1 unit agar kloter FEFO langsung terbentuk.',
            'image_file.image' => 'File harus berupa gambar (JPG, PNG, WebP).',
            'image_file.mimes' => 'Format gambar yang diizinkan hanya JPG, PNG, dan WebP.',
            'image_file.max' => 'Ukuran file asli maksimal 20 MB.',
        ]);

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug;
        $counter = 1;
        while (Item::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $initialStock = (int) $validated['initial_stock'];
        $normalPrice = (float) ($validated['normal_price'] ?? 0);
        $status = $isRetail ? ($validated['status'] ?? 'active') : 'active';
        $isFeatured = $isRetail && $status !== 'archived' && $request->boolean('is_featured', false);

        $imageUrl = null;
        if ($isRetail) {
            if ($request->hasFile('image_file')) {
                $imageUrl = $this->imageOptimizer->storeOptimized($request->file('image_file'), 'products');
            } else {
                $imageUrl = 'images/placeholder/product.jpg';
            }
        }

        $item = Item::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'type' => 'product',
            'inventory_type' => $validated['inventory_type'],
            'category_id' => $validated['category_id'] ?? null,
            'unit' => $validated['unit'],
            'size' => $isRetail ? ($validated['size'] ?? null) : null,
            'normal_price' => $normalPrice,
            'promo_price' => $isRetail && isset($validated['promo_price']) ? (float) $validated['promo_price'] : null,
            'promo_start' => $isRetail ? ($validated['promo_start'] ?? null) : null,
            'promo_end' => $isRetail ? ($validated['promo_end'] ?? null) : null,
            'points_earned' => $isRetail ? Item::calculateDefaultRewardPoints($normalPrice) : 0,
            'image_url' => $imageUrl,
            'stock' => 0, // Incremented atomically by initial batch below
            'min_stock_alert' => max(1, (int) ($validated['min_stock_alert'] ?? 5)),
            'status' => $status,
            'is_featured' => $isFeatured,
            'description' => $isRetail ? ($validated['description'] ?? null) : ($validated['notes'] ?? null),
            'benefits' => $isRetail ? Item::parseBenefitsInput($request->input('benefits')) : null,
        ]);

        $this->inventoryService->addStockBatch(
            $item,
            $initialStock,
            $validated['expired_date'] ?? null,
            null,
            $validated['notes'] ?? 'Stok awal barang',
            auth()->user()
        );

        AuditLog::record(
            action: 'CREATE_INVENTORY_ITEM',
            module: 'Inventory',
            recordId: (string) $item->id,
            newValues: Arr::except($validated, ['image_file']),
            description: "Membuat data barang inventaris baru: {$item->name} ({$item->inventory_type_label}) satuan {$item->unit}."
        );

        return redirect()->route('admin.inventory')->with('success', "Barang '{$item->name}' ({$item->inventory_type_label}) berhasil ditambahkan ke inventaris klinik.");
    }

    /**
     * Safely delete an inventory item (only if stock is 0).
     */
    public function destroyItem(int $id): RedirectResponse
    {
        $item = Item::findOrFail($id);

        if ($item->stock > 0) {
            return back()->with('error', "Barang '{$item->name}' tidak dapat dihapus karena masih memiliki sisa stok ({$item->stock} {$item->unit}). Harap nol-kan stok melalui menu Catat Rusak/ED terlebih dahulu sebelum menghapus data barang.");
        }

        $itemName = $item->name;
        $item->batches()->delete();
        $item->delete();

        AuditLog::record(
            action: 'DELETE_INVENTORY_ITEM',
            module: 'Inventory',
            recordId: (string) $id,
            description: "Menghapus barang inventaris '{$itemName}' dari sistem."
        );

        return redirect()->route('admin.inventory')->with('success', "Barang '{$itemName}' berhasil dihapus dari inventaris klinik.");
    }

    /**
     * Get active batches of a specific item for quick modal inspection.
     */
    public function batches(int $itemId): JsonResponse
    {
        $item = Item::with('batches')->findOrFail($itemId);

        $usableRank = 0;
        $batches = $item->batches->map(function (ItemBatch $b) use (&$usableRank) {
            $isExpired = $b->isExpired();
            $computedStatus = $isExpired ? 'expired' : ($b->stock <= 0 ? 'depleted' : 'active');
            $fefoRank = null;
            if ($computedStatus === 'active') {
                $usableRank++;
                $fefoRank = $usableRank;
            }

            return [
                'id' => $b->id,
                'batch_code' => $b->batch_code,
                'stock' => $b->stock,
                'initial_stock' => $b->initial_stock,
                'expired_date' => $b->formatted_expired_date,
                'formatted_expired_date' => $b->formatted_expired_date,
                'created_at_display' => $b->created_at ? $b->created_at->translatedFormat('d M Y') : '-',
                'is_expired' => $isExpired,
                'is_expiring_soon' => $b->isExpiringSoon(90),
                'status' => $computedStatus,
                'status_label' => $b->status_label,
                'fefo_rank' => $fefoRank,
                'notes' => $b->notes ?: '-',
            ];
        });

        return response()->json([
            'success' => true,
            'item' => [
                'id' => $item->id,
                'name' => $item->name,
                'unit' => $item->unit ?: 'Pcs',
                'stock' => $item->stock,
                'inventory_type' => $item->inventory_type_label,
            ],
            'batches' => $batches,
        ]);
    }

    /**
     * Export inventory report to Excel (.xlsx) or CSV.
     */
    public function export(Request $request): Response|StreamedResponse
    {
        $filters = [
            'type' => $request->query('type', 'all'),
            'status' => $request->query('status', 'all'),
            'search' => $request->query('search'),
            'category_id' => $request->query('category_id'),
            'sort' => InventoryService::resolveSortOption($request->query('sort')),
        ];

        $format = strtolower((string) $request->query('format', 'csv'));

        if ($format === 'xlsx' || $format === 'excel') {
            $spreadsheet = $this->inventoryService->exportToExcel($filters);
            $filename = 'Laporan_Stok_FEFO_'.Carbon::now()->format('Ymd_His');

            return $this->excelService->downloadResponse($spreadsheet, $filename);
        }

        $csv = $this->inventoryService->exportToCsv($filters);
        $filename = 'Laporan_Total_Stok_Barang_'.Carbon::now()->format('Ymd_His').'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Download the official Excel (.xlsx) import template for clinic inventory.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = $this->inventoryService->generateImportTemplateSpreadsheet();

        return $this->excelService->downloadResponse($spreadsheet, 'Template_Import_Inventaris_Klinik');
    }

    /**
     * Import inventory data from Excel (.xlsx, .xls) or CSV file.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => [
                'required',
                'file',
                'max:5120',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $ext = strtolower((string) $value->getClientOriginalExtension());
                    if (! in_array($ext, ['xlsx', 'xls', 'csv', 'txt'], true)) {
                        $fail('Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).');
                    }
                },
            ],
        ], [
            'csv_file.required' => 'Pilih file Excel (.xlsx, .xls) atau CSV untuk diunggah.',
            'csv_file.max' => 'Ukuran file impor maksimal 5 MB.',
        ]);

        $file = $request->file('csv_file');
        $realPath = $file->getRealPath();
        $ext = strtolower((string) $file->getClientOriginalExtension());

        try {
            $spreadsheet = $this->loadImportSpreadsheet($realPath, $ext);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal membaca file Excel / CSV. Pastikan file tidak rusak atau terproteksi password.');
        }

        $sheet = $spreadsheet->getSheet(0);
        $parsed = $this->extractImportRowsFromSheet($sheet);

        if (empty($parsed['rows'])) {
            return back()->with('error', 'Tidak ada baris data valid yang ditemukan. Unduh template Excel resmi dan isi data mulai baris yang disediakan.');
        }

        $importedCount = 0;
        $invalidDateNames = [];
        $categoriesByName = Category::forProducts()
            ->get()
            ->keyBy(fn (Category $cat): string => mb_strtolower(trim($cat->name)));

        DB::transaction(function () use ($parsed, $categoriesByName, &$importedCount, &$invalidDateNames): void {
            foreach ($parsed['rows'] as $row) {
                $name = $row['name'];
                $unit = $row['unit'];
                $price = $row['price'];
                $stock = $row['stock'];
                $edNormalized = $row['expired_date'];
                $keterangan = $row['notes'];

                if ($row['invalid_date']) {
                    $invalidDateNames[] = $name;
                }

                $baseSlug = Str::slug($name);
                $item = Item::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->orWhere('slug', $baseSlug)
                    ->first();

                $explicitInvType = $row['classification'] !== ''
                    ? $this->resolveInventoryTypeLabel($row['classification'])
                    : null;

                $matchedCategoryId = null;
                if ($row['category'] !== '' && ! in_array(mb_strtolower($row['category']), ['-', 'umum'], true)) {
                    $matchedCategoryId = $categoriesByName->get(mb_strtolower($row['category']))?->id;
                }

                if (! $item) {
                    $invType = $explicitInvType ?? $this->detectInventoryTypeFromKeywords($name, $unit);
                    $isRetail = $invType === 'retail';

                    $slug = $baseSlug ?: 'item';
                    $c = 1;
                    while (Item::where('slug', $slug)->exists()) {
                        $slug = "{$baseSlug}-{$c}";
                        $c++;
                    }

                    $item = Item::create([
                        'name' => $name,
                        'slug' => $slug,
                        'type' => 'product',
                        'inventory_type' => $invType,
                        'category_id' => $isRetail ? $matchedCategoryId : null,
                        'unit' => $unit,
                        'normal_price' => $price,
                        'points_earned' => $isRetail ? Item::calculateDefaultRewardPoints($price) : 0,
                        'image_url' => $isRetail ? 'images/placeholder/product.jpg' : null,
                        'stock' => 0,
                        'min_stock_alert' => 5,
                        'status' => 'active',
                        'description' => $keterangan ?: null,
                    ]);
                } else {
                    $updatePayload = [];
                    if ($row['has_unit']) {
                        $updatePayload['unit'] = $unit;
                    }

                    // Preserve existing inventory_type unless user explicitly specified classification column
                    if ($explicitInvType !== null) {
                        $updatePayload['inventory_type'] = $explicitInvType;
                    }
                    if ($price > 0 && (float) $item->normal_price <= 0) {
                        $updatePayload['normal_price'] = $price;
                        if (($updatePayload['inventory_type'] ?? $item->inventory_type) === 'retail') {
                            $updatePayload['points_earned'] = Item::calculateDefaultRewardPoints($price);
                        }
                    }
                    if ($matchedCategoryId !== null && empty($item->category_id)) {
                        $updatePayload['category_id'] = $matchedCategoryId;
                    }
                    if (($updatePayload['inventory_type'] ?? $item->inventory_type) === 'retail' && empty($item->image_url)) {
                        $updatePayload['image_url'] = 'images/placeholder/product.jpg';
                    }

                    $item->update($updatePayload);
                }

                if ($stock > 0) {
                    $this->inventoryService->addStockBatch(
                        $item,
                        $stock,
                        $edNormalized,
                        null,
                        $keterangan ?: 'Import Data Stok Excel',
                        auth()->user()
                    );
                }

                $importedCount++;
            }
        });

        AuditLog::record(
            action: 'IMPORT_INVENTORY_EXCEL',
            module: 'Inventory',
            recordId: 'import',
            newValues: [
                'file_format' => $ext,
                'imported_rows' => $importedCount,
                'skipped_rows' => $parsed['skipped'],
            ],
            description: "Staf mengimpor {$importedCount} data barang dari file {$ext} ke inventaris klinik."
        );

        $message = "Berhasil mengimpor {$importedCount} data barang ke inventaris klinik!";
        if ($parsed['skipped'] > 0) {
            $message .= " ({$parsed['skipped']} baris kosong/ringkasan dilewati.)";
        }
        if (! empty($invalidDateNames)) {
            $sampleNames = implode(', ', array_slice($invalidDateNames, 0, 3));
            $message .= " Catatan: format Expired Date pada [{$sampleNames}] tidak dikenali sehingga disimpan tanpa ED.";
        }

        return redirect()->route('admin.inventory')->with('success', $message);
    }

    /**
     * Load .xlsx, .xls, or .csv file into a PhpSpreadsheet workbook safely.
     */
    protected function loadImportSpreadsheet(string $realPath, string $extension): Spreadsheet
    {
        if (in_array($extension, ['csv', 'txt'], true)) {
            $delimiter = $this->detectCsvDelimiter($realPath);
            $reader = new CsvReader;
            $reader->setDelimiter($delimiter);
            $reader->setEnclosure('"');
            $reader->setInputEncoding('UTF-8');

            return $reader->load($realPath);
        }

        $reader = IOFactory::createReaderForFile($realPath);

        return $reader->load($realPath);
    }

    /**
     * Auto-detect CSV delimiter (comma, semicolon, or tab) by counting occurrences on sample lines.
     */
    protected function detectCsvDelimiter(string $realPath): string
    {
        $handle = fopen($realPath, 'r');
        if (! $handle) {
            return ',';
        }

        $sample = '';
        $linesRead = 0;
        while (! feof($handle) && $linesRead < 5) {
            $line = fgets($handle);
            if ($line === false) {
                break;
            }
            if ($linesRead === 0) {
                $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
            }
            if (trim($line) !== '') {
                $sample .= $line."\n";
                $linesRead++;
            }
        }
        fclose($handle);

        $counts = [
            ',' => substr_count($sample, ','),
            ';' => substr_count($sample, ';'),
            "\t" => substr_count($sample, "\t"),
        ];

        arsort($counts);
        $best = array_key_first($counts);

        return ($best !== null && $counts[$best] > 0) ? $best : ',';
    }

    /**
     * Extract normalized inventory rows from a worksheet regardless of clinic title rows or column order.
     *
     * @return array{rows: array<int, array<string, mixed>>, skipped: int}
     */
    protected function extractImportRowsFromSheet(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestDataRow();
        $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        if ($highestRow < 1 || $highestColIndex < 1) {
            return ['rows' => [], 'skipped' => 0];
        }

        // 1. Locate header row (row 1 for plain CSV/Excel, row 6 for branded clinic exports/templates)
        $headerRowIndex = 1;
        $columnMap = [];
        $maxScanRow = min(15, $highestRow);

        for ($r = 1; $r <= $maxScanRow; $r++) {
            $candidateMap = [];
            for ($c = 1; $c <= $highestColIndex; $c++) {
                $rawHeader = trim((string) $sheet->getCell([$c, $r])->getValue());
                if ($r === 1 && $c === 1) {
                    $rawHeader = preg_replace('/^\xEF\xBB\xBF/', '', $rawHeader) ?? $rawHeader;
                }
                $key = $this->mapHeaderColumnKey($rawHeader);
                if ($key !== null && ! isset($candidateMap[$key])) {
                    $candidateMap[$key] = $c;
                }
            }

            if (isset($candidateMap['name'])) {
                $headerRowIndex = $r;
                $columnMap = $candidateMap;
                break;
            }
        }

        // Positional fallback matching legacy 11-column CSV/Excel template when no named header matched
        if (! isset($columnMap['name'])) {
            $headerRowIndex = 0;
            $columnMap = [
                'name' => 2,
                'unit' => 3,
                'price' => 4,
                'stok_awal' => 5,
                'masuk' => 6,
                'stok_akhir' => 9,
                'expired_date' => 10,
                'notes' => 11,
            ];
        }

        $rows = [];
        $skipped = 0;

        for ($r = $headerRowIndex + 1; $r <= $highestRow; $r++) {
            $nameRaw = trim((string) $this->readCellScalarValue($sheet, $columnMap['name'], $r));

            // Check if whole row is blank
            if ($nameRaw === '') {
                $hasAnyContent = false;
                for ($c = 1; $c <= min($highestColIndex, 12); $c++) {
                    if (trim((string) $this->readCellScalarValue($sheet, $c, $r)) !== '') {
                        $hasAnyContent = true;
                        break;
                    }
                }
                if ($hasAnyContent) {
                    $skipped++;
                }

                continue;
            }

            $upperName = mb_strtoupper($nameRaw);
            if (
                $upperName === 'NAMA PRODUK'
                || $upperName === 'NAMA PRODUK / BARANG'
                || str_contains($upperName, 'TOTAL KUANTITAS')
                || str_starts_with($upperName, 'TOTAL ')
                || $upperName === 'TOTAL'
                || str_starts_with($upperName, 'TIDAK ADA DATA BARANG')
            ) {
                $skipped++;

                continue;
            }

            $classificationRaw = isset($columnMap['classification'])
                ? trim((string) $this->readCellScalarValue($sheet, $columnMap['classification'], $r))
                : '';

            $categoryRaw = isset($columnMap['category'])
                ? trim((string) $this->readCellScalarValue($sheet, $columnMap['category'], $r))
                : '';

            $unitRaw = isset($columnMap['unit'])
                ? trim((string) $this->readCellScalarValue($sheet, $columnMap['unit'], $r))
                : '';
            $unit = $unitRaw !== '' ? $unitRaw : 'Pcs';

            $priceRaw = isset($columnMap['price'])
                ? $this->readCellScalarValue($sheet, $columnMap['price'], $r)
                : 0;
            $price = $this->parseImportPrice($priceRaw);

            $stock = $this->resolveImportStockQuantity($sheet, $columnMap, $r);

            $expiredDate = null;
            $invalidDate = false;
            if (isset($columnMap['expired_date'])) {
                $edCell = $sheet->getCell([$columnMap['expired_date'], $r]);
                $edVal = $this->readCellScalarValue($sheet, $columnMap['expired_date'], $r);

                if (is_numeric($edVal) && ExcelDate::isDateTime($edCell)) {
                    $expiredDate = ExcelDate::excelToDateTimeObject((float) $edVal)->format('Y-m-d');
                } else {
                    $expiredDate = InventoryService::parseFlexibleExpiryDate($edVal, $invalidDate);
                }
            }

            $notesRaw = isset($columnMap['notes'])
                ? trim((string) $this->readCellScalarValue($sheet, $columnMap['notes'], $r))
                : '';
            if ($notesRaw === '-') {
                $notesRaw = '';
            }

            $rows[] = [
                'name' => $nameRaw,
                'classification' => $classificationRaw,
                'category' => $categoryRaw,
                'unit' => $unit,
                'has_unit' => $unitRaw !== '',
                'price' => $price,
                'stock' => $stock,
                'expired_date' => $expiredDate,
                'invalid_date' => $invalidDate,
                'notes' => $notesRaw,
            ];
        }

        return ['rows' => $rows, 'skipped' => $skipped];
    }

    /**
     * Read calculated scalar cell value safely (falling back to raw value on formula error).
     */
    protected function readCellScalarValue(Worksheet $sheet, int $col, int $row): mixed
    {
        $cell = $sheet->getCell([$col, $row]);

        try {
            $value = $cell->getCalculatedValue();
        } catch (\Throwable) {
            $value = $cell->getValue();
        }

        return $value;
    }

    /**
     * Normalize header caption to an internal import field key.
     */
    protected function mapHeaderColumnKey(string $header): ?string
    {
        $normalized = mb_strtolower(trim(preg_replace('/\s+/', ' ', $header) ?? $header));
        if ($normalized === '') {
            return null;
        }

        return match (true) {
            str_contains($normalized, 'nama produk'),
            str_contains($normalized, 'nama barang'),
            str_contains($normalized, 'nama item'),
            $normalized === 'produk',
            $normalized === 'barang' => 'name',
            str_contains($normalized, 'klasifikasi'),
            str_contains($normalized, 'tipe barang'),
            str_contains($normalized, 'tipe inventaris'),
            str_contains($normalized, 'jenis barang') => 'classification',
            str_contains($normalized, 'kategori') => 'category',
            str_contains($normalized, 'harga') => 'price',
            str_contains($normalized, 'satuan'),
            $normalized === 'unit' => 'unit',
            str_contains($normalized, 'status') => null,
            str_contains($normalized, 'stok masuk'),
            $normalized === 'masuk' => 'masuk',
            str_contains($normalized, 'stok awal') => 'stok_awal',
            str_contains($normalized, 'stok akhir'),
            str_contains($normalized, 'stok fisik'),
            $normalized === 'stok' => 'stok_akhir',
            str_contains($normalized, 'expired'),
            str_contains($normalized, 'kedaluwarsa'),
            str_contains($normalized, 'kadaluwarsa'),
            $normalized === 'ed' => 'expired_date',
            str_contains($normalized, 'keterangan'),
            str_contains($normalized, 'catatan') => 'notes',
            default => null,
        };
    }

    /**
     * Resolve stock quantity across Masuk, Stok Akhir/Fisik, and Stok Awal columns cleanly.
     *
     * @param  array<string, int>  $columnMap
     */
    protected function resolveImportStockQuantity(Worksheet $sheet, array $columnMap, int $row): int
    {
        $parseQty = function (string $key) use ($sheet, $columnMap, $row): int {
            if (! isset($columnMap[$key])) {
                return 0;
            }
            $val = $this->readCellScalarValue($sheet, $columnMap[$key], $row);
            if (is_int($val) || is_float($val)) {
                return max(0, (int) round($val));
            }
            $digits = preg_replace('/[^0-9]/', '', (string) $val);

            return $digits !== '' ? max(0, (int) $digits) : 0;
        };

        $masuk = $parseQty('masuk');
        if ($masuk > 0) {
            return $masuk;
        }

        $stokAkhir = $parseQty('stok_akhir');
        if ($stokAkhir > 0) {
            return $stokAkhir;
        }

        return $parseQty('stok_awal');
    }

    /**
     * Parse price values formatted as integers, floats, or Indonesian Rupiah strings ("Rp 150.000").
     */
    protected function parseImportPrice(mixed $raw): float
    {
        if (is_int($raw) || is_float($raw)) {
            return max(0.0, (float) $raw);
        }

        $text = trim((string) $raw);
        if ($text === '' || $text === '-') {
            return 0.0;
        }

        $cleaned = preg_replace('/[^0-9.,]/', '', $text) ?? '';
        if ($cleaned === '') {
            return 0.0;
        }

        // Convert "150.000,50" -> "150000.50"
        if (str_contains($cleaned, ',') && str_contains($cleaned, '.')) {
            if (strrpos($cleaned, ',') > strrpos($cleaned, '.')) {
                $cleaned = str_replace('.', '', $cleaned);
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                $cleaned = str_replace(',', '', $cleaned);
            }
        } elseif (str_contains($cleaned, ',')) {
            $cleaned = preg_match('/,\d{3}$/', $cleaned)
                ? str_replace(',', '', $cleaned)
                : str_replace(',', '.', $cleaned);
        } elseif (preg_match('/\.\d{3}$/', $cleaned)) {
            $cleaned = str_replace('.', '', $cleaned);
        }

        return is_numeric($cleaned) ? max(0.0, (float) $cleaned) : 0.0;
    }

    /**
     * Map explicit human-readable classification labels to database inventory_type enums.
     */
    protected function resolveInventoryTypeLabel(string $label): ?string
    {
        $lower = mb_strtolower(trim($label));
        if ($lower === '' || $lower === '-') {
            return null;
        }

        return match (true) {
            in_array($lower, ['retail', 'skincare', 'produk skincare', 'produk skincare (retail)'], true)
                || str_contains($lower, 'retail')
                || str_contains($lower, 'skincare') => 'retail',
            in_array($lower, ['treatment_material', 'bahan medis', 'bahan treatment', 'bahan treatment medis'], true)
                || str_contains($lower, 'medis')
                || str_contains($lower, 'treatment') => 'treatment_material',
            in_array($lower, ['operational', 'bhp', 'alat bhp', 'alat operasional', 'alat operasional (bhp)'], true)
                || str_contains($lower, 'bhp')
                || str_contains($lower, 'operasional') => 'operational',
            default => null,
        };
    }

    /**
     * Fallback keyword/unit classification for legacy imports lacking an explicit classification column.
     */
    protected function detectInventoryTypeFromKeywords(string $name, string $unit): string
    {
        $lowerName = mb_strtolower($name);
        $lowerUnit = mb_strtolower($unit);

        if (
            in_array($lowerUnit, ['ampul', 'syringe', 'vial', 'pouch'], true)
            || str_contains($lowerName, 'filler')
            || str_contains($lowerName, 'dermaheal')
            || str_contains($lowerName, 'peel')
        ) {
            return 'treatment_material';
        }

        if (
            in_array($lowerUnit, ['roll', 'box', 'pack'], true)
            || str_contains($lowerName, 'tisu')
            || str_contains($lowerName, 'sarung tangan')
            || str_contains($lowerName, 'alkohol')
            || str_contains($lowerName, 'spuit')
            || str_contains($lowerName, 'jarum')
        ) {
            return 'operational';
        }

        return 'retail';
    }
}
