<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Excel\ExcelDocumentService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminUserController extends Controller
{
    public function __construct(
        protected ?ExcelDocumentService $excelService = null
    ) {
        $this->excelService ??= app(ExcelDocumentService::class);
    }

    /**
     * Build filtered and sorted query for internal clinic staff accounts.
     */
    protected function buildUsersQuery(Request $request, ?string $defaultSort = null): Builder
    {
        $search = trim((string) $request->query('search', ''));
        $status = strtolower(trim((string) $request->query('status', '')));
        $sort = (string) $request->query('sort', $defaultSort ?? '');

        $query = User::whereIn('role', ['admin', 'owner']);

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && in_array($status, ['active', 'inactive'], true)) {
            $query->where('status', $status);
        }

        match ($sort) {
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            'status_asc' => $query->orderBy('role')->orderBy('name'),
            'newest' => $query->orderByDesc('updated_at')->orderByDesc('id'),
            default => $query->latest('id'),
        };

        return $query;
    }

    /**
     * Display a listing of internal clinic staff (admin & owner).
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status'); // 'active', 'inactive'

        $users = $this->buildUsersQuery($request)->paginate(15)->withQueryString();

        $adminUsers = $users->through(function (User $u) {
            return (object) [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone ?? '-',
                'role' => ucfirst($u->role),
                'rawRole' => $u->role,
                'status' => ucfirst($u->status ?? 'active'),
                'rawStatus' => $u->status ?? 'active',
                'lastActivity' => $u->updated_at ? $u->updated_at->diffForHumans() : '-',
            ];
        });

        return view('pages.admin.users.index', compact('adminUsers', 'users', 'search', 'status'));
    }

    /**
     * Export internal staff account list to branded Excel (.xlsx) or UTF-8 CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $rows = $this->buildUsersQuery($request, 'name_asc')->get();

        AuditLog::record(
            action: 'EXPORT_STAFF_USERS',
            module: 'Users',
            recordId: 'export',
            newValues: ['format' => $format, 'count' => $rows->count()],
            description: 'Owner '.auth()->user()?->name." mengekspor {$rows->count()} data akun staf internal ({$format})."
        );

        $dateSuffix = Carbon::now()->format('Y-m-d');

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($rows): void {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, [
                    'No',
                    'Nama Lengkap',
                    'Email Login',
                    'No. WhatsApp',
                    'Peran Hak Akses',
                    'Status Akun',
                    'Aktivitas Terakhir',
                ]);

                foreach ($rows as $idx => $u) {
                    fputcsv($handle, [
                        $idx + 1,
                        $u->name,
                        $u->email,
                        $u->phone ?: '-',
                        ucfirst((string) $u->role),
                        ucfirst((string) ($u->status ?? 'active')),
                        $u->updated_at ? $u->updated_at->format('d/m/Y H:i') : '-',
                    ]);
                }

                fclose($handle);
            }, "data_akun_staf_{$dateSuffix}.csv", [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $spreadsheet = $this->excelService->createSpreadsheet('Data Akun Staf Klinik');
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Akun Staf');

        $columns = [
            'No',
            'Nama Lengkap',
            'Email Login',
            'No. WhatsApp',
            'Peran Hak Akses',
            'Status Akun',
            'Aktivitas Terakhir',
        ];

        $headerRow = $this->excelService->addClinicHeader(
            $sheet,
            'Laporan Daftar Pengguna & Staf Klinik',
            'Daftar Akun Owner & Admin Operasional',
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
            $sheet->setCellValue("A{$currentRow}", 'Tidak ada data staf yang cocok dengan kriteria filter.');
            $sheet->mergeCells("A{$currentRow}:G{$currentRow}");
            $sheet->getStyle("A{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getRowDimension($currentRow)->setRowHeight(24);
        } else {
            foreach ($rows as $idx => $u) {
                $sheet->setCellValue("A{$currentRow}", $idx + 1);
                $sheet->setCellValue("B{$currentRow}", $u->name);
                $sheet->setCellValue("C{$currentRow}", $u->email);
                $sheet->setCellValue("D{$currentRow}", $u->phone ?: '-');
                $sheet->setCellValue("E{$currentRow}", ucfirst((string) $u->role));
                $sheet->setCellValue("F{$currentRow}", ucfirst((string) ($u->status ?? 'active')));
                $sheet->setCellValue("G{$currentRow}", $u->updated_at ? $u->updated_at->format('d/m/Y H:i') : '-');
                $currentRow++;
            }

            $this->excelService->styleDataRows(
                $sheet,
                $dataStartRow,
                $currentRow - 1,
                count($columns),
                [],
                [
                    1 => Alignment::HORIZONTAL_CENTER,
                    5 => Alignment::HORIZONTAL_CENTER,
                    6 => Alignment::HORIZONTAL_CENTER,
                    7 => Alignment::HORIZONTAL_CENTER,
                ]
            );
        }

        $this->excelService->autoFitColumns($sheet, count($columns), [
            1 => 6,
            2 => 26,
            3 => 30,
            4 => 18,
            5 => 18,
            6 => 14,
            7 => 20,
        ]);

        return $this->excelService->downloadResponse($spreadsheet, "data_akun_staf_{$dateSuffix}");
    }

    /**
     * Store a newly created staff account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25', 'unique:users,phone'],
            'role' => ['required', 'in:admin,owner'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'phone.unique' => 'Nomor WhatsApp sudah digunakan.',
            'role.required' => 'Pilih peran hak akses (Role).',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'status' => 'active',
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        AuditLog::record(
            action: 'CREATE_STAFF_ACCOUNT',
            module: 'Users',
            recordId: (string) $user->id,
            description: 'Owner '.auth()->user()?->name." membuat akun staf baru: {$user->name} ({$user->email}, Role: {$user->role})"
        );

        return redirect()->route('admin.users')->with('success', "Akun staf '{$user->name}' (Role: {$user->role}) berhasil dibuat!");
    }

    /**
     * Update an internal staff account.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->role === 'customer') {
            abort(403, 'Aksi ini hanya diperbolehkan untuk akun staf internal.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:25', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'in:admin,owner'],
            'status' => ['required', 'in:active,inactive'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $oldRole = $user->role;
        $oldStatus = $user->status;

        $user->name = $validated['name'];
        $user->email = strtolower(trim($validated['email']));
        $user->phone = $validated['phone'] ?? null;
        $user->role = $validated['role'];
        $user->status = $validated['status'];

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        AuditLog::record(
            action: 'UPDATE_STAFF_ACCOUNT',
            module: 'Users',
            recordId: (string) $user->id,
            oldValues: ['role' => $oldRole, 'status' => $oldStatus],
            newValues: ['role' => $user->role, 'status' => $user->status],
            description: 'Owner '.auth()->user()?->name." memperbarui akses staf {$user->name} ({$user->email})"
        );

        return redirect()->route('admin.users')->with('success', "Data akun staf '{$user->name}' berhasil diperbarui.");
    }
}
