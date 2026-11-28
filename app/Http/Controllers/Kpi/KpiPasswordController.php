<?php

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class KpiPasswordController extends Controller
{
    /**
     * Tampilkan form ganti password pertama kali untuk karyawan.
     */
    public function edit(Request $request): View
    {
        return view('pages.kpi.password', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Simpan password baru karyawan dan nonaktifkan must_change_password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Password saat ini (sementara) wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('kpi.dashboard')
            ->with('success', 'Password Anda berhasil diperbarui. Selamat datang di Modul KPI!');
    }
}
