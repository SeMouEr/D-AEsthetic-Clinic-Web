<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAuditLogController extends Controller
{
    /**
     * Display a paginated listing of system audit logs.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'module' => ['nullable', 'string', 'max:50'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'name_asc', 'name_desc', 'status_asc'])],
        ]);

        $search = trim($validated['search'] ?? '');
        $module = $validated['module'] ?? '';
        $sort = $validated['sort'] ?? 'newest';
        $query = AuditLog::with('user');

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('action', 'like', "%{$search}%")
                    ->orWhere('actor_name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('record_id', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%");
            });
        }

        if ($module !== '') {
            $query->where('module', $module);
        }

        match ($sort) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'name_asc' => $query->orderBy('actor_name')->orderBy('id'),
            'name_desc' => $query->orderByDesc('actor_name')->orderByDesc('id'),
            'status_asc' => $query->orderBy('module')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $auditLogs = $query->paginate(20)->withQueryString();

        $modules = AuditLog::query()
            ->whereNotNull('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->all();
        if (empty($modules)) {
            $modules = ['Bookings', 'Treatments', 'Points', 'Customers', 'Rewards', 'Users', 'Settings', 'LoyaltyPolicy'];
        }
        $modules = collect($modules)
            ->mapWithKeys(fn (string $module): array => [
                $module => (new AuditLog(['module' => $module]))->humanModule,
            ])
            ->all();

        return view('pages.admin.audit-logs.index', compact('auditLogs', 'search', 'module', 'modules', 'sort'));
    }
}
