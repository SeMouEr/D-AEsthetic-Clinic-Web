<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\MembershipTier;
use App\Models\Setting;
use App\Models\User;
use App\Services\LoyaltyPointService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const WELCOME_BONUS_POINTS = 10;

    /**
     * Show login form.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->authenticatedRedirect(Auth::user());
        }

        if (session()->has('errors') || session()->has('error') || session()->has('status') || session()->has('warning')) {
            session()->reflash();

            return redirect()->route('home', ['modal' => 'login']);
        }

        return view('pages.auth.login');
    }

    /**
     * Handle login authentication (Email or WhatsApp phone).
     */
    public function login(Request $request): RedirectResponse|JsonResponse
    {
        // Support both identifier and auth_identifier (from modal)
        $identifier = trim((string) ($request->input('identifier') ?? $request->input('auth_identifier') ?? ''));
        $password = (string) ($request->input('password') ?? $request->input('auth_password') ?? '');

        $request->merge([
            'identifier' => $identifier,
            'password' => $password,
        ]);

        $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'Email atau Nomor WhatsApp wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Rate Limiting (5 attempts per minute per identifier/IP)
        $throttleKey = Str::transliterate(Str::lower($identifier).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'identifier' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        // Determine if identifier is an email or WhatsApp phone number
        $user = null;
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', strtolower($identifier))->first();
        } else {
            $phone = preg_replace('/[^0-9]/', '', $identifier);
            if (str_starts_with($phone, '62')) {
                $phone = '0'.substr($phone, 2);
            }

            $user = User::where(function ($query) use ($phone, $identifier) {
                $query->where('phone', $phone)
                    ->orWhere('phone', $identifier);
            })->first();
        }

        if (! $user) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'identifier' => 'Akun dengan email atau nomor WhatsApp tersebut belum terdaftar. Silakan daftar terlebih dahulu.',
            ]);
        }

        if (! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'password' => 'Password yang Anda masukkan salah.',
            ]);
        }

        // Check if user status is active
        if ($user->status && $user->status !== 'active') {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'identifier' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin klinik.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // If customer is flagged to change password, redirect to security page
        if ($user->must_change_password && $user->role === 'customer') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Login berhasil. Silakan perbarui password Anda.',
                    'redirect' => route('account.security', [], false),
                ]);
            }

            return redirect()->to(route('account.security', [], false))
                ->with('warning', 'Password Anda baru saja direset oleh admin. Mohon ganti password baru Anda.');
        }

        // If employee is flagged to change password, redirect to kpi password page
        if ($user->must_change_password && $user->role === 'karyawan') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Login berhasil. Silakan perbarui password sementara Anda.',
                    'redirect' => route('kpi.password', [], false),
                ]);
            }

            return redirect()->to(route('kpi.password', [], false))
                ->with('warning', 'Silakan perbarui password sementara Anda sebelum melanjutkan.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => $this->getRedirectUrl($user),
            ]);
        }

        return $this->authenticatedRedirect($user);
    }

    /**
     * Show registration form.
     */
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->authenticatedRedirect(Auth::user());
        }

        return view('pages.auth.register');
    }

    /**
     * Show the password recovery form.
     */
    public function showForgotPassword(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->authenticatedRedirect(Auth::user());
        }

        return view('pages.auth.forgot-password');
    }

    /**
     * Send a password reset link through Laravel's configured mailer.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $status = Password::sendResetLink([
            'email' => strtolower(trim($validated['email'])),
        ]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => __($status),
            ]);
        }

        return back()->with('status', __($status));
    }

    /**
     * Show the password reset form.
     */
    public function showResetPassword(string $token, Request $request): View
    {
        return view('pages.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Apply a password reset from a valid broker token.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $status = Password::reset(
            $validated,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => __($status),
            ]);
        }

        return redirect()->route('login')->with('status', __($status));
    }

    /**
     * Handle customer registration.
     */
    public function register(Request $request): RedirectResponse|JsonResponse
    {
        // Map alternative modal field names if present
        $name = $request->input('name') ?? $request->input('reg_name');
        $phone = $request->input('phone') ?? $request->input('whatsapp') ?? $request->input('reg_whatsapp');
        $email = $request->input('email') ?? $request->input('reg_email');
        $birthdate = $request->input('birthdate') ?? $request->input('reg_birthdate');
        $password = $request->input('password') ?? $request->input('reg_password');
        $passwordConfirmation = $request->input('password_confirmation') ?? $request->input('reg_password_confirmation');
        $referral = $request->input('referral_code') ?? $request->input('referral') ?? $request->input('reg_referral');

        // Normalize phone number
        if ($phone) {
            $phone = preg_replace('/[^0-9]/', '', (string) $phone);
            if (str_starts_with($phone, '62')) {
                $phone = '0'.substr($phone, 2);
            }
        }

        $request->merge([
            'name' => $name,
            'phone' => $phone,
            'email' => $email ? strtolower(trim((string) $email)) : null,
            'birthdate' => $birthdate,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
            'referral_code' => $referral ? strtoupper(trim((string) $referral)) : null,
        ]);

        $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s\'\.,\-]+$/u'],
            'phone' => ['required', 'string', 'min:9', 'max:16', 'unique:users,phone'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'birthdate' => ['required', 'date', 'before_or_equal:'.now()->subYears(18)->toDateString()],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'referral_code' => ['nullable', 'string', 'exists:users,referral_code'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.regex' => 'Nama lengkap hanya boleh berisi huruf dan tanda baca nama (tidak boleh mengandung angka).',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.unique' => 'Nomor WhatsApp ini sudah terdaftar.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'birthdate.required' => 'Tanggal lahir wajib diisi.',
            'birthdate.before_or_equal' => 'Usia minimal untuk mendaftar adalah 18 tahun.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'referral_code.exists' => 'Kode referral tidak ditemukan.',
        ]);

        // Bronze tier as default (with robust fallback)
        $bronzeTier = MembershipTier::where('name', 'Bronze')->first()
            ?? MembershipTier::orderBy('min_lifetime_points', 'asc')->first()
            ?? MembershipTier::create([
                'name' => 'Bronze',
                'badge_color' => 'amber',
                'min_lifetime_points' => 0,
                'discount_percentage' => 0.00,
                'perks' => ['Welcome bonus 10 poin', 'Tukar poin langsung jadi potongan transaksi kasir'],
                'description' => 'Tier awal untuk setiap anggota baru D\'AEsthetic Clinic.',
            ]);

        // Generate unique Member ID: DAE-M-XXXXXX
        $memberId = User::generateUniqueMemberId();

        // Generate unique Referral Code: DAE-XXXXXX
        $myReferralCode = User::generateUniqueReferralCode();

        // Check referrer
        $referredById = null;
        if ($request->filled('referral_code')) {
            $referrer = User::where('referral_code', $request->referral_code)->first();
            $referredById = $referrer?->id;
        }

        $user = DB::transaction(function () use ($request, $bronzeTier, $memberId, $myReferralCode, $referredById): User {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'birthdate' => $request->birthdate,
                'password' => Hash::make($request->password),
                'role' => 'customer',
                'status' => 'active',
                'membership_tier_id' => $bronzeTier?->id,
                'member_id' => $memberId,
                'referral_code' => $myReferralCode,
                'referred_by_id' => $referredById,
                'referral_status' => $referredById ? 'pending' : 'none',
                'available_points' => 0,
                'lifetime_points' => 0,
                'points_expire_at' => now()->addMonthsNoOverflow(Setting::getPointsExpiryMonths()),
                'joined_at' => now(),
                'must_change_password' => false,
            ]);

            // Award welcome bonus cleanly via LoyaltyPointService (only adds available_points, not lifetime_points)
            app(LoyaltyPointService::class)->awardWelcomeBonus($user);

            // Award referee registration bonus if registered with valid referral code
            app(LoyaltyPointService::class)->awardRefereeRegistrationBonus($user);

            return $user->fresh();
        });

        Auth::login($user);
        $request->session()->regenerate();

        $bonusMsg = $user->available_points > 0 ? " dan mendapatkan bonus {$user->available_points} poin." : '.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Selamat datang di D'AEsthetic Clinic, {$user->name}!{$bonusMsg}",
                'redirect' => route('customer.home', [], false),
            ]);
        }

        return redirect()->to(route('customer.home', [], false))
            ->with('success', "Selamat datang di D'AEsthetic Clinic, {$user->name}! Akun membership Bronze Anda aktif{$bonusMsg}");
    }

    /**
     * Handle user logout.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Determine redirect route based on role.
     */
    private function authenticatedRedirect(User $user): RedirectResponse
    {
        return redirect()->intended($this->getRedirectUrl($user));
    }

    /**
     * Get redirect URL based on role.
     */
    private function getRedirectUrl(User $user): string
    {
        if ($user->must_change_password && $user->role === 'customer') {
            return route('account.security', [], false);
        }

        if ($user->must_change_password && $user->role === 'karyawan') {
            return route('kpi.password', [], false);
        }

        if ($user->role === 'customer') {
            return route('customer.home', [], false);
        }

        if ($user->role === 'karyawan') {
            return route('kpi.dashboard', [], false);
        }

        if (in_array($user->role, ['admin', 'owner'], true)) {
            return route('admin.dashboard', [], false);
        }

        return '/';
    }
}
