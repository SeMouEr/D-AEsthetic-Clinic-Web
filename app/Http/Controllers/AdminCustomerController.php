<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\MembershipTier;
use App\Models\PointTransaction;
use App\Models\Setting;
use App\Models\User;
use App\Services\Excel\ExcelDocumentService;
use App\Services\LoyaltyPointService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCustomerController extends Controller
{
    public function __construct(
        protected ?ExcelDocumentService $excelService = null
    ) {
        $this->excelService ??= app(ExcelDocumentService::class);
    }

    /**
     * Build filtered and sorted query for customer listings and exports.
     */
    protected function buildCustomersQuery(Request $request, ?string $defaultSort = 'newest'): Builder
    {
        $search = trim((string) $request->query('search', ''));
        $tier = trim((string) $request->query('tier', ''));
        $status = strtolower(trim((string) $request->query('status', '')));
        $sort = (string) $request->query('sort', $defaultSort ?? 'newest');

        $query = User::with('membershipTier')
            ->withMax(['bookings as last_treatment_at' => function ($bookingQuery): void {
                $bookingQuery->where('status', 'completed');
            }], 'booking_date')
            ->where('role', 'customer');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('member_id', 'like', "%{$search}%");
            });
        }

        if ($tier !== '' && ! in_array(strtolower($tier), ['all', 'semua'], true)) {
            $query->whereHas('membershipTier', fn (Builder $tq) => $tq->whereRaw('LOWER(name) = ?', [strtolower($tier)]));
        }

        if ($status !== '' && in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        match ($sort) {
            'oldest' => $query->orderBy('id'),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'num_desc' => $query->orderByDesc('available_points')->orderByDesc('id'),
            'num_asc' => $query->orderBy('available_points')->orderByDesc('id'),
            default => $query->latest('id'),
        };

        return $query;
    }

    /**
     * Display a listing of clinic customers/patients.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $tier = $request->query('tier');
        $status = $request->query('status'); // 'active', 'inactive'

        $customers = $this->buildCustomersQuery($request)->paginate(50)->withQueryString();

        $adminCustomers = $customers->through(function (User $c) {
            return (object) [
                'id' => $c->id,
                'name' => $c->name,
                'email' => $c->email,
                'phone' => $c->phone,
                'memberId' => $c->member_id,
                'tier' => $c->tier_name,
                'availablePoints' => (int) $c->available_points,
                'lifetimePoints' => (int) $c->lifetime_points,
                'lastTreatment' => $c->last_treatment_at
                    ? Carbon::parse($c->last_treatment_at)->format('d M Y')
                    : 'Belum ada kunjungan',
                'status' => ucfirst((string) ($c->status ?? 'active')),
                'clinicalNote' => $c->clinical_notes,
                'internalNote' => $c->internal_notes,
            ];
        });

        $tiers = MembershipTier::orderBy('min_lifetime_points')->get();

        return view('pages.admin.customers.index', compact('customers', 'adminCustomers', 'tiers', 'search', 'tier', 'status'));
    }

    /**
     * Export filtered customer list to branded Excel (.xlsx) or UTF-8 CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $rows = $this->buildCustomersQuery($request)->get();

        AuditLog::record(
            action: 'EXPORT_CUSTOMERS',
            module: 'Customers',
            recordId: 'export',
            newValues: ['format' => $format, 'count' => $rows->count()],
            description: 'Staf '.auth()->user()?->name." mengekspor {$rows->count()} data customer/pasien ({$format})."
        );

        $dateSuffix = Carbon::now()->format('Y-m-d');

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($rows): void {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, [
                    'No',
                    'Member ID',
                    'Nama Customer',
                    'No. WhatsApp',
                    'Email',
                    'Membership Tier',
                    'Poin Tersedia',
                    'Total Poin Lifetime',
                    'Treatment Terakhir',
                    'Status',
                    'Terdaftar Sejak',
                ]);

                foreach ($rows as $idx => $c) {
                    fputcsv($handle, [
                        $idx + 1,
                        $c->member_id ?: '-',
                        $c->name,
                        $c->phone ?: '-',
                        $c->email ?: '-',
                        $c->tier_name,
                        (int) $c->available_points,
                        (int) $c->lifetime_points,
                        $c->last_treatment_at ? Carbon::parse($c->last_treatment_at)->format('d/m/Y') : 'Belum ada kunjungan',
                        ucfirst((string) ($c->status ?? 'active')),
                        $c->created_at ? $c->created_at->format('d/m/Y') : '-',
                    ]);
                }

                fclose($handle);
            }, "data_customer_klinik_{$dateSuffix}.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $spreadsheet = $this->excelService->createSpreadsheet('Data Customer & Pasien');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Customer');

        $columns = [
            'No',
            'Member ID',
            'Nama Customer',
            'No. WhatsApp',
            'Email',
            'Membership Tier',
            'Poin Tersedia',
            'Total Poin Lifetime',
            'Treatment Terakhir',
            'Status',
            'Terdaftar Sejak',
        ];

        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'Laporan Data Customer & Pasien Klinik',
            'Rekapitulasi Database Pasien & Membership',
            count($columns)
        );

        foreach ($columns as $idx => $heading) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $heading);
        }
        $this->excelService->styleHeaderRow($sheet, $headerRow, count($columns));

        $dataStartRow = $headerRow + 1;
        $currentRow = $dataStartRow;

        if ($rows->isEmpty()) {
            $sheet->setCellValue("A{$currentRow}", 'Tidak ada data customer yang cocok dengan kriteria filter.');
            $sheet->mergeCells("A{$currentRow}:K{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(24);
        } else {
            foreach ($rows as $idx => $c) {
                $sheet->setCellValue("A{$currentRow}", $idx + 1);
                $sheet->setCellValue("B{$currentRow}", $c->member_id ?: '-');
                $sheet->setCellValue("C{$currentRow}", $c->name);
                $sheet->setCellValue("D{$currentRow}", $c->phone ?: '-');
                $sheet->setCellValue("E{$currentRow}", $c->email ?: '-');
                $sheet->setCellValue("F{$currentRow}", $c->tier_name);
                $sheet->setCellValue("G{$currentRow}", (int) $c->available_points);
                $sheet->setCellValue("H{$currentRow}", (int) $c->lifetime_points);
                $sheet->setCellValue("I{$currentRow}", $c->last_treatment_at ? Carbon::parse($c->last_treatment_at)->format('d/m/Y') : 'Belum ada kunjungan');
                $sheet->setCellValue("J{$currentRow}", ucfirst((string) ($c->status ?? 'active')));
                $sheet->setCellValue("K{$currentRow}", $c->created_at ? $c->created_at->format('d/m/Y') : '-');
                $currentRow++;
            }

            $this->excelService->styleDataRows(
                $sheet,
                $dataStartRow,
                $currentRow - 1,
                count($columns),
                [
                    7 => ExcelDocumentService::FORMAT_INTEGER,
                    8 => ExcelDocumentService::FORMAT_INTEGER,
                ],
                [
                    1 => Alignment::HORIZONTAL_CENTER,
                    2 => Alignment::HORIZONTAL_CENTER,
                    6 => Alignment::HORIZONTAL_CENTER,
                    7 => Alignment::HORIZONTAL_RIGHT,
                    8 => Alignment::HORIZONTAL_RIGHT,
                    9 => Alignment::HORIZONTAL_CENTER,
                    10 => Alignment::HORIZONTAL_CENTER,
                    11 => Alignment::HORIZONTAL_CENTER,
                ]
            );
        }

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 6,
            2 => 16,
            3 => 26,
            4 => 18,
            5 => 28,
            6 => 16,
            7 => 15,
            8 => 18,
            9 => 20,
            10 => 12,
            11 => 16,
        ]);

        return $this->excelService->downloadResponse($spreadsheet, "data_customer_klinik_{$dateSuffix}");
    }

    /**
     * Display single customer profile and medical details.
     */
    public function show(Request $request, int $id): View
    {
        return $this->renderMemberDetails($id, $request->query('from') === 'memberships');
    }

    public function updateNotes(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'skin_type' => ['nullable', 'string', 'max:50'],
            'skin_condition' => ['nullable', 'string', 'max:150'],
            'complaint' => ['nullable', 'string', 'max:2000'],
            'allergy' => ['nullable', 'string', 'max:1000'],
            'medical_history' => ['nullable', 'string', 'max:2000'],
            'current_medication' => ['nullable', 'string', 'max:1000'],
            'clinical_notes' => ['nullable', 'string', 'max:2000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $user->update($validated);

        AuditLog::record(
            action: 'UPDATE_CUSTOMER_NOTES',
            module: 'Customers',
            recordId: (string) $user->id,
            description: 'Staf '.auth()->user()?->name." memperbarui profil medis & riwayat kulit pasien {$user->name}"
        );

        return back()->with('success', 'Profil medis dan riwayat kulit pasien berhasil disimpan.');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        abort_unless(auth()->user()?->isOwner(), 403, 'Hanya Owner yang dapat mengubah status akun member.');
        abort_unless($user->role === 'customer', 404, 'Member tidak ditemukan.');

        $oldStatus = $user->status;
        $user->status = $oldStatus === 'active' ? 'inactive' : 'active';
        $user->save();

        AuditLog::record(
            action: $user->status === 'inactive' ? 'DEACTIVATE_CUSTOMER' : 'REACTIVATE_CUSTOMER',
            module: 'Customers',
            recordId: (string) $user->id,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $user->status],
            description: 'Owner '.auth()->user()?->name.($user->status === 'inactive'
                ? " menonaktifkan akun member {$user->name}"
                : " mengaktifkan kembali akun member {$user->name}")
        );

        $message = $user->status === 'inactive'
            ? 'Akun member dinonaktifkan. Riwayat treatment dan poin tetap tersimpan.'
            : 'Akun member berhasil diaktifkan kembali.';

        return back()->with('success', $message);
    }

    /**
     * Display memberships list.
     */
    public function membershipIndex(Request $request): View
    {
        $search = $request->query('search');
        $tier = $request->query('tier');

        $query = User::with('membershipTier')
            ->where('role', 'customer')
            ->latest('id');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('member_id', 'like', "%{$search}%");
            });
        }

        if (! empty($tier)) {
            $query->whereHas('membershipTier', fn ($tq) => $tq->where('name', $tier));
        }

        $members = $query->paginate(50)->withQueryString();

        $adminCustomers = $members->through(function (User $m) {
            return (object) [
                'id' => $m->id,
                'name' => $m->name,
                'email' => $m->email,
                'phone' => $m->phone,
                'memberId' => $m->member_id,
                'tier' => $m->tier_name,
                'availablePoints' => (int) $m->available_points,
                'lifetimePoints' => (int) $m->lifetime_points,
                'pointsExpireAt' => $m->points_expire_at ? \Carbon\Carbon::parse($m->points_expire_at)->translatedFormat('d M Y') : '-',
                'status' => ucfirst((string) ($m->status ?? 'active')),
            ];
        });

        return view('pages.admin.memberships.index', compact('members', 'adminCustomers', 'search', 'tier'));
    }

    /**
     * Display single membership details with real history and referrals.
     */
    public function membershipShow(int $id): View
    {
        return $this->renderMemberDetails($id, true);
    }

    private function renderMemberDetails(int $id, bool $fromMembershipList): View
    {
        /** @var User $user */
        $user = User::with([
            'membershipTier',
            'bookings' => fn ($q) => $q->with('treatment', 'teamMember')->latest('booking_date')->latest('booking_time'),
            'referrals' => fn ($q) => $q->latest('id'),
            'pointTransactions' => fn ($q) => $q->latest('id')->take(20),
        ])->where('role', 'customer')->findOrFail($id);

        $lastCompletedBooking = $user->bookings->firstWhere('status', 'completed');

        $member = (object) [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'memberId' => $user->member_id,
            'tier' => $user->tier_name,
            'availablePoints' => (int) $user->available_points,
            'lifetimePoints' => (int) $user->lifetime_points,
            'joinedAt' => $user->joined_at ? $user->joined_at->translatedFormat('d F Y') : ($user->created_at ? $user->created_at->translatedFormat('d F Y') : '-'),
            'status' => ucfirst((string) ($user->status ?? 'active')),
            'referralCode' => $user->referral_code,
            'referralCount' => $user->referrals->count(),
            'referralSource' => $user->referred_by_id ? 'Terdaftar melalui referral' : 'Daftar tanpa kode referral',
            'lastTreatment' => $lastCompletedBooking?->treatment?->name ?? 'Belum ada kunjungan',
            'lastTreatmentDate' => $lastCompletedBooking?->booking_date?->translatedFormat('d M Y'),
        ];

        // Real treatment history
        $treatmentHistory = $user->bookings
            ->where('status', 'completed')
            ->map(fn ($apt) => (object) [
                'date' => $apt->booking_date ? $apt->booking_date->format('d M Y') : '-',
                'treatment' => $apt->treatment?->name ?? 'Treatment Medis',
                'doctor' => $apt->teamMember?->name ?? 'dr. Ummi Hani',
                'cost' => 'Rp '.number_format((float) $apt->price, 0, ',', '.'),
                'pointsEarned' => (int) $apt->points_earned,
                'status' => 'Completed',
            ]);

        if (! Setting::isReferralEnabled()) {
            $referralBonusSummary = 'Program bonus referral saat ini sedang dinonaktifkan di pengaturan Aturan Poin.';
        } else {
            $referralMethod = (string) Setting::get('referral_reward_method', 'fixed');
            $referralMinSpend = max(0, (int) Setting::get('referral_min_spend', 100000));
            $minSpendText = 'minimal Rp '.number_format($referralMinSpend, 0, ',', '.');

            if ($referralMethod === 'spend') {
                $threshold = max(1, (int) Setting::get('referral_spend_threshold', 10000));
                $ptsPerThreshold = max(0, (int) Setting::get('referral_points_per_threshold', 1));
                $referralBonusSummary = 'Setiap kali teman mendaftar dengan kode ini dan menyelesaikan transaksi '.$minSpendText.', member memperoleh bonus '.$ptsPerThreshold.' poin per kelipatan Rp '.number_format($threshold, 0, ',', '.').' sesuai Aturan Poin aktif.';
            } else {
                $fixedPoints = Setting::getReferralRewardPoints();
                $referralBonusSummary = 'Setiap kali teman mendaftar dengan kode ini dan menyelesaikan treatment pertama ('.$minSpendText.'), member menerima bonus '.number_format($fixedPoints).' poin loyalitas.';
            }
        }

        $referralTransactions = PointTransaction::query()
            ->where('user_id', $user->id)
            ->where('type', 'referral')
            ->where('direction', 'credit')
            ->get(['amount', 'idempotency_key', 'policy_snapshot']);

        // Real referrals
        $memberReferrals = $user->referrals->map(function (User $r) use ($referralTransactions): object {
            $awardedPoints = (int) $referralTransactions
                ->filter(function (PointTransaction $tx) use ($r): bool {
                    $snapshotRefereeId = is_array($tx->policy_snapshot) ? ($tx->policy_snapshot['referee_id'] ?? null) : null;
                    if ((int) $snapshotRefereeId === (int) $r->id) {
                        return true;
                    }

                    $key = (string) $tx->idempotency_key;

                    return $key === "referral_referee_{$r->id}" || str_starts_with($key, "referral_recurring_{$r->id}_");
                })
                ->sum('amount');

            return (object) [
                'name' => $r->name,
                'phone' => $r->phone,
                'joinedDate' => $r->created_at ? $r->created_at->format('d M Y') : '-',
                'bonusPoints' => $awardedPoints,
                'bonusLabel' => $awardedPoints > 0 ? '+'.number_format($awardedPoints).' Poin' : 'Belum cair',
                'status' => $r->bookings()->where('status', 'completed')->exists() ? 'Treatment Selesai (Bonus Cair)' : 'Belum Treatment',
            ];
        });

        // Real points ledger for this member
        $adminPointsLedger = $user->pointTransactions->map(fn ($pt) => (object) [
            'date' => $pt->created_at ? $pt->created_at->format('d M Y H:i') : '-',
            'reason' => $pt->description ?: ucfirst((string) $pt->type),
            'type' => ucfirst(str_replace('_', ' ', (string) $pt->type)),
            'createdBy' => $pt->created_by ? (str_starts_with($pt->created_by, 'Admin') ? $pt->created_by : 'Admin: '.$pt->created_by) : 'Sistem',
            'source' => $pt->source ?? 'Internal',
            'amount' => $pt->direction === 'debit' ? -abs((int) $pt->amount) : abs((int) $pt->amount),
        ]);

        $backRoute = $fromMembershipList ? route('admin.memberships') : route('admin.customers');
        $backLabel = $fromMembershipList ? 'Kembali ke Daftar Membership' : 'Kembali ke Data Customer';
        $tierRetention = app(LoyaltyPointService::class)->getTierRetentionSummary($user);

        return view('pages.admin.customers.show', compact(
            'member',
            'user',
            'treatmentHistory',
            'memberReferrals',
            'referralBonusSummary',
            'adminPointsLedger',
            'backRoute',
            'backLabel',
            'tierRetention'
        ));
    }

    /**
     * Extend a Silver/Gold member's tier retention period manually (Owner only).
     */
    public function extendTier(Request $request, int $id): RedirectResponse
    {
        abort_unless(auth()->user()?->isOwner(), 403, 'Akses terbatas hanya untuk Owner klinik.');

        $member = User::where('role', 'customer')->findOrFail($id);
        $validated = $request->validate([
            'months' => ['required', 'integer', 'min:1', 'max:36'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'months.required' => 'Durasi perpanjangan wajib dipilih.',
            'months.min' => 'Durasi perpanjangan minimal 1 bulan.',
            'reason.required' => 'Alasan perpanjangan wajib diisi untuk catatan audit.',
            'reason.min' => 'Alasan perpanjangan minimal 3 karakter.',
        ]);

        try {
            /** @var User $actor */
            $actor = auth()->user();
            $updated = app(LoyaltyPointService::class)->extendMemberTier(
                $member,
                (int) $validated['months'],
                trim((string) $validated['reason']),
                $actor
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Masa berlaku {$updated->tier_name} Member berhasil diperpanjang hingga {$updated->tier_expires_at?->translatedFormat('d F Y')}.");
    }
}
