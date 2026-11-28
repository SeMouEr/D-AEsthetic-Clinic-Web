<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MustChangePasswordMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->must_change_password) {
                // Allow accessing change password route, change password submit route, and logout
                $exemptRoutes = [
                    'account.security', 'account.security.update',
                    'customer.security', 'customer.security.update',
                    'kpi.password', 'kpi.password.update',
                    'logout',
                ];

                if (! in_array($request->route()?->getName(), $exemptRoutes, true)) {
                    if ($user->role === 'karyawan') {
                        return redirect()->route('kpi.password')
                            ->with('warning', 'Silakan perbarui password sementara Anda sebelum melanjutkan.');
                    }

                    return redirect()->route('account.security')
                        ->with('warning', 'Password Anda telah di-reset oleh admin klinik. Silakan buat password baru Anda sebelum melanjutkan.');
                }
            }
        }

        return $next($request);
    }
}
