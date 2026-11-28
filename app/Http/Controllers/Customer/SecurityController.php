<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SecurityController extends Controller
{
    /**
     * Show customer security and change password page.
     */
    public function show(): View
    {
        $user = Auth::user();

        return view('pages.customer.security.index', [
            'user' => $user,
            'mustChangePassword' => (bool) $user->must_change_password,
        ]);
    }

    /**
     * Update customer password.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $rules = [
            'password' => ['required', 'string', 'min:8', 'confirmed', Password::defaults()],
        ];

        // If not forced to change password, require current password confirmation
        if (! $user->must_change_password) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $messages = [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini yang Anda masukkan salah.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ];

        $request->validate($rules, $messages);

        $user->update([
            'password' => Hash::make($request->password),
            'must_change_password' => false,
        ]);

        return redirect()->route('customer.home')
            ->with('success', 'Password Anda berhasil diperbarui! Silakan gunakan password baru ini untuk login berikutnya.');
    }
}
