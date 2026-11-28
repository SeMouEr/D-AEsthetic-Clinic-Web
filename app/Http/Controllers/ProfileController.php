<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ImageOptimizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly ImageOptimizerService $imageOptimizer) {}

    /**
     * Show the profile edit page for Admin and Owner.
     */
    public function editAdmin(): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('pages.admin.profile.index', [
            'user' => $user,
        ]);
    }

    /**
     * Update Admin/Owner personal profile details and avatar.
     */
    public function updateAdmin(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => $this->normalisePhone($request->input('phone')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'min:9', 'max:16', Rule::unique('users', 'phone')->ignore($user->id)],
            'birthdate' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'phone.unique' => 'Nomor WhatsApp ini sudah digunakan oleh akun lain.',
            'avatar.image' => 'File foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto profil yang didukung adalah JPEG, PNG, JPG, dan WebP.',
            'avatar.max' => 'Ukuran file asli maksimal 20 MB. File di atas 3 MB akan dikompres otomatis.',
        ]);

        if ($request->boolean('remove_avatar')) {
            if ($user->avatar_url && ! str_starts_with($user->avatar_url, 'http')) {
                Storage::disk('public')->delete($user->avatar_url);
            }
            $user->avatar_url = null;
        } elseif ($request->hasFile('avatar')) {
            if ($user->avatar_url && ! str_starts_with($user->avatar_url, 'http')) {
                Storage::disk('public')->delete($user->avatar_url);
            }

            $path = $this->imageOptimizer->storeOptimized($request->file('avatar'), 'avatars');
            $user->avatar_url = $path;
        }

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'birthdate' => $validated['birthdate'] ?? null,
            'address' => $validated['address'] ?? null,
            'occupation' => $validated['occupation'] ?? null,
        ]);

        $user->save();

        return redirect()->route('admin.profile')
            ->with('success', 'Profil akun Anda berhasil diperbarui!');
    }

    /**
     * Update Admin/Owner password.
     */
    public function updateAdminPassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini yang Anda masukkan salah.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($request->password),
            'must_change_password' => false,
        ]);

        return redirect()->route('admin.profile')
            ->with('success', 'Kata sandi akun Anda berhasil diperbarui!');
    }

    /**
     * Show customer profile.
     */
    public function editCustomer(): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('pages.customer.profile.index', [
            'user' => $user,
        ]);
    }

    /**
     * Update Customer profile.
     */
    public function updateCustomer(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => $this->normalisePhone($request->input('phone')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['required', 'string', 'min:9', 'max:16', Rule::unique('users', 'phone')->ignore($user->id)],
            'birthdate' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'address' => ['nullable', 'string', 'max:500'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'skin_type' => ['nullable', 'string', 'max:50'],
            'skin_condition' => ['nullable', 'string', 'max:150'],
            'complaint' => ['nullable', 'string', 'max:1000'],
            'allergy' => ['nullable', 'string', 'max:500'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:20480'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.unique' => 'Nomor WhatsApp ini sudah digunakan oleh akun lain.',
            'avatar.max' => 'Ukuran file asli maksimal 20 MB. File di atas 3 MB akan dikompres otomatis.',
        ]);

        if ($request->boolean('remove_avatar')) {
            if ($user->avatar_url && ! str_starts_with($user->avatar_url, 'http')) {
                Storage::disk('public')->delete($user->avatar_url);
            }
            $user->avatar_url = null;
        } elseif ($request->hasFile('avatar')) {
            if ($user->avatar_url && ! str_starts_with($user->avatar_url, 'http')) {
                Storage::disk('public')->delete($user->avatar_url);
            }

            $path = $this->imageOptimizer->storeOptimized($request->file('avatar'), 'avatars');
            $user->avatar_url = $path;
        }

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'birthdate' => $validated['birthdate'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'address' => $validated['address'] ?? null,
            'occupation' => $validated['occupation'] ?? null,
            'skin_type' => $validated['skin_type'] ?? null,
            'skin_condition' => $validated['skin_condition'] ?? null,
            'complaint' => $validated['complaint'] ?? null,
            'allergy' => $validated['allergy'] ?? null,
        ]);

        $user->save();

        return redirect()->route('customer.profile')
            ->with('success', 'Profil Anda berhasil diperbarui!');
    }

    /**
     * Update Customer password.
     */
    public function updateCustomerPassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', Password::defaults()],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($request->password),
            'must_change_password' => false,
        ]);

        return redirect()->route('customer.profile')
            ->with('success', 'Kata sandi Anda berhasil diperbarui!');
    }

    private function normalisePhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $normalised = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if (str_starts_with($normalised, '62')) {
            $normalised = '0'.substr($normalised, 2);
        }

        return $normalised;
    }
}
