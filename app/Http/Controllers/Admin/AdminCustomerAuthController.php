<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminCustomerAuthController extends Controller
{
    /**
     * Reset a customer's password and flag them to change password upon next login.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $currentUser = Auth::user();

        if (! $currentUser || ! in_array($currentUser->role, ['admin', 'owner'], true)) {
            abort(403, 'Akses ditolak. Hanya staf admin atau owner yang berhak mereset password pasien.');
        }

        if ($user->role !== 'customer') {
            abort(403, 'Hanya akun customer/pasien yang dapat direset melalui tindakan ini.');
        }

        $tempPassword = 'Dae'.random_int(100000, 999999);

        DB::transaction(function () use ($currentUser, $request, $tempPassword, $user): void {
            $user->update([
                'password' => Hash::make($tempPassword),
                'must_change_password' => true,
            ]);

            AuditLog::create([
                'user_id' => $currentUser->id,
                'actor_name' => $currentUser->name,
                'action' => 'RESET_CUSTOMER_PASSWORD',
                'description' => "Staf {$currentUser->name} mereset password customer {$user->name} ({$user->email})",
                'ip_address' => $request->ip(),
            ]);
        });

        return back()
            ->with('success', "Password untuk {$user->name} berhasil di-reset.")
            ->with('temp_password', $tempPassword)
            ->with('reset_customer_name', $user->name)
            ->with('reset_customer_phone', $user->phone);
    }
}
