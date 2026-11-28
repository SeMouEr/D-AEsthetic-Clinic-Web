<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class RecordAdminActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = Carbon::now();
        $response = $next($request);

        if (! $this->shouldRecord($request, $response)) {
            return $response;
        }

        $user = $request->user();
        $hasDetailedLog = AuditLog::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $startedAt)
            ->exists();

        if ($hasDetailedLog) {
            return $response;
        }

        $module = $this->moduleName($request);

        AuditLog::record(
            action: 'ADMIN_ACTIVITY',
            module: $module,
            recordId: $this->recordId($request),
            description: $this->description($request, $module)
        );

        return $response;
    }

    private function shouldRecord(Request $request, Response $response): bool
    {
        if (! $request->user() || ! in_array($request->user()->role, ['admin', 'owner'], true)) {
            return false;
        }

        if (! in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return false;
        }

        if ($response->getStatusCode() >= 400 || ($request->hasSession() && $request->session()->has('errors'))) {
            return false;
        }

        return ! str_contains((string) $request->route()?->getName(), 'audit');
    }

    private function moduleName(Request $request): string
    {
        $segment = $request->segment(2) ?: 'sistem';

        return match ($segment) {
            'bookings' => 'Bookings',
            'customers' => 'Customers',
            'products' => 'Products',
            'treatments' => 'Treatments',
            'events' => 'Events',
            'rewards' => 'Rewards',
            'points' => 'Poin Member',
            'settings' => 'Pengaturan',
            'users' => 'Akun Staf',
            default => ucfirst(str_replace('-', ' ', $segment)),
        };
    }

    private function recordId(Request $request): ?string
    {
        foreach (['id', 'treatment', 'product', 'event', 'reward', 'user', 'booking'] as $key) {
            $value = $request->route($key);
            if (is_scalar($value)) {
                return (string) $value;
            }

            if (is_object($value) && method_exists($value, 'getKey')) {
                return (string) $value->getKey();
            }
        }

        return null;
    }

    private function description(Request $request, string $module): string
    {
        $verb = match (strtoupper($request->method())) {
            'POST' => 'menyimpan data baru atau menjalankan tindakan',
            'PUT', 'PATCH' => 'memperbarui data',
            'DELETE' => 'menghapus data',
            default => 'menjalankan aktivitas',
        };

        return ucfirst($verb).' pada modul '.$module.'.';
    }
}
