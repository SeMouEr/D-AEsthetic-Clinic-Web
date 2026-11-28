<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminPointController extends Controller
{
    /**
     * Display points ledger with real database transactions and filter.
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status'); // 'Credit', 'Debit'
        $type = $request->query('type');

        $query = PointTransaction::with('user.membershipTier')->latest('id');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('source', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('member_id', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($status && in_array(strtolower($status), ['credit', 'debit'], true)) {
            $query->where('direction', strtolower($status));
        }

        if ($type) {
            $query->where('type', $type);
        }

        $ledger = $query->paginate(50)->withQueryString();

        // Map for view compatibility
        $adminPointsLedger = $ledger->through(function (PointTransaction $t) {
            $typeLabel = match (strtolower((string) $t->type)) {
                'earn' => 'Perolehan Transaksi',
                'redeem' => 'Penukaran Diskon',
                'welcome_bonus' => 'Bonus Pendaftaran',
                'referral_bonus' => 'Bonus Referral',
                'birthday_reward' => 'Hadiah Ulang Tahun',
                'adjustment' => 'Penyesuaian Manual',
                'expired' => 'Kedaluwarsa',
                default => ucfirst(str_replace('_', ' ', (string) $t->type)),
            };

            return (object) [
                'id' => $t->id,
                'member' => $t->user?->name ?? 'Pasien Tamu',
                'memberId' => $t->user?->member_id ?? '-',
                'phone' => $t->user?->phone ?? '-',
                'direction' => ucfirst($t->direction),
                'type' => $typeLabel,
                'reason' => $t->description ?: $typeLabel,
                'date' => $t->created_at ? $t->created_at->format('d M Y H:i') : '-',
                'createdBy' => $t->created_by ? (str_starts_with($t->created_by, 'Admin') ? $t->created_by : 'Admin: '.$t->created_by) : 'Sistem',
                'amount' => $t->direction === 'debit' ? -abs((int) $t->amount) : abs((int) $t->amount),
            ];
        });

        // Members for the point adjustment dropdown
        $members = User::where('role', 'customer')
            ->orderBy('name')
            ->get(['id', 'name', 'member_id', 'available_points', 'lifetime_points']);

        return view('pages.admin.points.index', compact('adminPointsLedger', 'ledger', 'members', 'search', 'status'));
    }

    /**
     * Perform an admin point adjustment with mandatory reason and ledger entry.
     */
    public function adjust(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'type' => ['required', 'in:add,subtract'],
            'amount' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'affect_lifetime' => ['nullable', 'boolean'],
        ], [
            'user_id.required' => 'Pilih member yang akan disesuaikan poinnya.',
            'amount.min' => 'Jumlah penyesuaian minimal 1 poin.',
            'reason.required' => 'Alasan penyesuaian poin wajib diisi.',
            'reason.min' => 'Alasan penyesuaian minimal 3 karakter.',
        ]);

        $affectLifetime = $request->boolean('affect_lifetime');
        $amount = (int) $validated['amount'];
        $type = $validated['type'];
        $reason = trim($validated['reason']);

        return DB::transaction(function () use ($validated, $affectLifetime, $amount, $type, $reason): RedirectResponse {
            /** @var User $targetUser */
            $targetUser = User::whereKey($validated['user_id'])->lockForUpdate()->firstOrFail();

            if ($targetUser->role !== 'customer') {
                return back()->with('error', 'Penyesuaian poin hanya dapat dilakukan untuk akun member customer.');
            }

            $currentAvailable = (int) $targetUser->available_points;
            $currentLifetime = (int) $targetUser->lifetime_points;

            if ($type === 'subtract') {
                if ($currentAvailable < $amount) {
                    return back()->withInput()->with('error', "Saldo poin member {$targetUser->name} tidak mencukupi (Tersedia: {$currentAvailable} pts). Pengurangan sebesar {$amount} pts ditolak.");
                }

                if ($affectLifetime && $currentLifetime < $amount) {
                    return back()->withInput()->with('error', "Akumulasi poin seumur hidup ({$currentLifetime} pts) lebih kecil dari jumlah pengurangan ({$amount} pts).");
                }

                $targetUser->decrement('available_points', $amount);
                if ($affectLifetime) {
                    $targetUser->decrement('lifetime_points', $amount);
                }

                PointTransaction::create([
                    'user_id' => $targetUser->id,
                    'amount' => -$amount,
                    'direction' => 'debit',
                    'affects_tier' => $affectLifetime,
                    'tier_points_amount' => $affectLifetime ? -$amount : 0,
                    'type' => 'adjustment',
                    'source' => 'Admin Correction',
                    'description' => "Koreksi Admin (Debit): {$reason}",
                    'created_by' => auth()->user()?->name ?? 'Admin',
                    'idempotency_key' => 'admin_adj_deb_'.uniqid().'_'.$targetUser->id,
                    'reference_id' => 'ADMIN-DEB-'.$targetUser->id.'-'.time(),
                ]);

                AuditLog::record(
                    action: 'ADJUST_POINTS_DEBIT',
                    module: 'Points',
                    recordId: (string) $targetUser->id,
                    oldValues: ['available_points' => $currentAvailable, 'lifetime_points' => $currentLifetime],
                    newValues: ['available_points' => $currentAvailable - $amount, 'lifetime_points' => $affectLifetime ? $currentLifetime - $amount : $currentLifetime],
                    description: 'Admin '.auth()->user()?->name." mengurangi {$amount} poin dari {$targetUser->name} ({$targetUser->member_id}). Alasan: {$reason}"
                );

                Notification::create([
                    'user_id' => $targetUser->id,
                    'title' => 'Penyesuaian Saldo Poin',
                    'message' => "Saldo poin Anda telah disesuaikan sebesar -{$amount} poin oleh admin. Keterangan: {$reason}.",
                    'icon' => 'adjustments',
                    'type' => 'point_adjustment',
                ]);

                return back()->with('success', "Berhasil mengurangi {$amount} poin dari member {$targetUser->name}.");
            }

            // Type is 'add'
            $targetUser->increment('available_points', $amount);
            if ($affectLifetime) {
                $targetUser->increment('lifetime_points', $amount);
            }

            PointTransaction::create([
                'user_id' => $targetUser->id,
                'amount' => $amount,
                'direction' => 'credit',
                'affects_tier' => $affectLifetime,
                'tier_points_amount' => $affectLifetime ? $amount : 0,
                'type' => 'adjustment',
                'source' => 'Admin Bonus',
                'description' => "Penyesuaian Admin (Kredit): {$reason}",
                'created_by' => auth()->user()?->name ?? 'Admin',
                'idempotency_key' => 'admin_adj_crd_'.uniqid().'_'.$targetUser->id,
                'reference_id' => 'ADMIN-CRD-'.$targetUser->id.'-'.time(),
            ]);

            $upgradedTier = $targetUser->checkAndUpgradeTier();

            AuditLog::record(
                action: 'ADJUST_POINTS_CREDIT',
                module: 'Points',
                recordId: (string) $targetUser->id,
                oldValues: ['available_points' => $currentAvailable, 'lifetime_points' => $currentLifetime],
                newValues: ['available_points' => $currentAvailable + $amount, 'lifetime_points' => $affectLifetime ? $currentLifetime + $amount : $currentLifetime],
                description: 'Admin '.auth()->user()?->name." menambahkan {$amount} poin untuk {$targetUser->name} ({$targetUser->member_id}). Alasan: {$reason}"
            );

            Notification::create([
                'user_id' => $targetUser->id,
                'title' => 'Poin Tambahan Diterima! ✨',
                'message' => "Anda menerima bonus penyesuaian +{$amount} poin dari admin klinik. Keterangan: {$reason}.",
                'icon' => 'gift',
                'type' => 'point_adjustment',
            ]);

            $msg = "Berhasil menambahkan {$amount} poin untuk member {$targetUser->name}.";
            if ($upgradedTier) {
                $msg .= " Selamat! Member berhasil naik ke tier {$upgradedTier->name}!";
            }

            return back()->with('success', $msg);
        });
    }
}
