<?php

namespace App\Http\Controllers\Kpi\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kpi\Owner\EmployeeCreateRequest;
use App\Http\Requests\Kpi\Owner\EmployeeUpdateRequest;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiRewardPosition;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use App\Services\Kpi\KpiPeriodLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KpiEmployeeController extends Controller
{
    public function __construct(
        protected KpiPeriodLifecycleService $lifecycleService
    ) {}

    public function index(Request $request): View
    {
        $search = $request->query('search');
        $unitFilter = $request->query('unit_id');
        $statusFilter = $request->query('status');

        $query = User::where('role', User::ROLE_KARYAWAN)
            ->with(['kpiProfile.unit', 'kpiProfile.rewardPosition']);

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (! empty($unitFilter)) {
            $query->whereHas('kpiProfile', function ($q) use ($unitFilter) {
                $q->where('unit_id', $unitFilter);
            });
        }

        if (! empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        $employees = $query->orderBy('name')->paginate(15)->withQueryString();
        $units = KpiUnit::orderBy('sort')->get();

        $activePeriod = $this->lifecycleService->resolvePeriod();
        $rewardPositions = $activePeriod
            ? KpiRewardPosition::where('period_id', $activePeriod->id)->orderBy('title')->get()
            : collect();

        if ($rewardPositions->isEmpty()) {
            $fallbackPeriodId = KpiRewardPosition::orderByDesc('period_id')->value('period_id');
            $rewardPositions = $fallbackPeriodId
                ? KpiRewardPosition::where('period_id', $fallbackPeriodId)->orderBy('title')->get()
                : collect();
        }

        return view('pages.kpi.kelola.karyawan', [
            'employees' => $employees,
            'units' => $units,
            'rewardPositions' => $rewardPositions,
            'activePositionsByCode' => $rewardPositions->keyBy('code'),
            'activePeriod' => $activePeriod,
            'currentSearch' => $search,
            'currentUnit' => $unitFilter,
            'currentStatus' => $statusFilter,
        ]);
    }

    public function store(EmployeeCreateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $tempPassword = Str::random(10);

        $unit = KpiUnit::findOrFail($validated['unit_id']);
        $isBeautician = ($unit->code === 'U2');

        DB::transaction(function () use ($validated, $tempPassword, $isBeautician, $request) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($tempPassword),
                'role' => User::ROLE_KARYAWAN,
                'status' => 'active',
                'must_change_password' => true,
            ]);

            $profile = KpiEmployeeProfile::create([
                'user_id' => $user->id,
                'unit_id' => $validated['unit_id'],
                'position' => $validated['position'],
                'qualification' => $isBeautician ? $validated['qualification'] : null,
                'is_unit_head' => filter_var($validated['is_unit_head'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'reward_position_id' => $validated['reward_position_id'] ?? null,
                'is_active' => true,
            ]);

            KpiActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'create_employee',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'before' => [],
                'after' => [
                    'user' => $user->only(['id', 'name', 'email', 'phone', 'role', 'status']),
                    'profile' => $profile->toArray(),
                ],
                'ip' => $request->ip(),
            ]);

            session()->flash('temp_password', $tempPassword);
            session()->flash('temp_password_email', $user->email);
            session()->flash('temp_password_name', $user->name);
        });

        return back()->with('success', 'Akun karyawan baru berhasil dibuat. Catat kata sandi sementara berikut.');
    }

    public function update(EmployeeUpdateRequest $request, User $employee): RedirectResponse
    {
        if (! $employee->isKaryawan()) {
            abort(403, 'Aksi hanya diperbolehkan untuk akun karyawan.');
        }

        $validated = $request->validated();
        $unit = KpiUnit::findOrFail($validated['unit_id']);
        $isBeautician = ($unit->code === 'U2');

        $profile = $employee->kpiProfile;
        $before = [
            'user' => $employee->only(['name', 'email', 'phone']),
            'profile' => $profile ? $profile->toArray() : [],
        ];

        DB::transaction(function () use ($employee, $profile, $validated, $isBeautician, $before, $request) {
            $employee->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
            ]);

            $newQualification = $isBeautician ? $validated['qualification'] : null;

            if ($profile) {
                $profile->update([
                    'unit_id' => $validated['unit_id'],
                    'position' => $validated['position'],
                    'qualification' => $newQualification,
                    'is_unit_head' => filter_var($validated['is_unit_head'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'reward_position_id' => $validated['reward_position_id'] ?? null,
                ]);
            } else {
                KpiEmployeeProfile::create([
                    'user_id' => $employee->id,
                    'unit_id' => $validated['unit_id'],
                    'position' => $validated['position'],
                    'qualification' => $newQualification,
                    'is_unit_head' => filter_var($validated['is_unit_head'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'reward_position_id' => $validated['reward_position_id'] ?? null,
                    'is_active' => true,
                ]);
            }

            $after = [
                'user' => $employee->fresh()->only(['name', 'email', 'phone']),
                'profile' => $employee->fresh()->kpiProfile?->toArray() ?? [],
            ];

            KpiActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'update_employee',
                'subject_type' => User::class,
                'subject_id' => $employee->id,
                'before' => $before,
                'after' => $after,
                'ip' => $request->ip(),
            ]);
        });

        return back()->with('success', "Data karyawan {$employee->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $employee): RedirectResponse
    {
        if (! $employee->isKaryawan()) {
            abort(403, 'Aksi hanya diperbolehkan untuk akun karyawan.');
        }

        $wasActive = ($employee->status === 'active');
        $newStatus = $wasActive ? 'inactive' : 'active';
        $newIsActive = ! $wasActive;

        DB::transaction(function () use ($employee, $newStatus, $newIsActive, $wasActive, $request) {
            $employee->update(['status' => $newStatus]);
            $employee->kpiProfile?->update(['is_active' => $newIsActive]);

            KpiActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'toggle_employee_status',
                'subject_type' => User::class,
                'subject_id' => $employee->id,
                'before' => ['status' => $wasActive ? 'active' : 'inactive', 'is_active' => $wasActive],
                'after' => ['status' => $newStatus, 'is_active' => $newIsActive],
                'ip' => $request->ip(),
            ]);
        });

        $actionText = $newIsActive ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('success', "Akun karyawan {$employee->name} berhasil {$actionText}.");
    }

    public function resetPassword(Request $request, User $employee): RedirectResponse
    {
        if (! $employee->isKaryawan()) {
            abort(403, 'Aksi hanya diperbolehkan untuk akun karyawan.');
        }

        $tempPassword = Str::random(10);

        DB::transaction(function () use ($employee, $tempPassword, $request) {
            $employee->update([
                'password' => Hash::make($tempPassword),
                'must_change_password' => true,
            ]);

            KpiActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'reset_employee_password',
                'subject_type' => User::class,
                'subject_id' => $employee->id,
                'before' => [],
                'after' => ['must_change_password' => true, 'reset_by' => auth()->id()],
                'ip' => $request->ip(),
            ]);

            session()->flash('temp_password', $tempPassword);
            session()->flash('temp_password_email', $employee->email);
            session()->flash('temp_password_name', $employee->name);
        });

        return back()->with('success', "Kata sandi karyawan {$employee->name} berhasil direset.");
    }
}
