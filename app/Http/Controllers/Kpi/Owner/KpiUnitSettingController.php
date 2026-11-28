<?php

namespace App\Http\Controllers\Kpi\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kpi\Owner\UnitSettingRequest;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KpiUnitSettingController extends Controller
{
    public function index(): View
    {
        $units = KpiUnit::withCount(['profiles', 'indicators'])->orderBy('sort')->get();

        return view('pages.kpi.kelola.unit', [
            'units' => $units,
        ]);
    }

    public function update(UnitSettingRequest $request, KpiUnit $unit): RedirectResponse
    {
        $validated = $request->validated();

        $duties = array_values(array_filter(
            $validated['duties'] ?? [],
            fn ($item) => is_string($item) && trim($item) !== ''
        ));

        $before = [
            'name' => $unit->name,
            'head_title' => $unit->head_title,
            'duties' => $unit->duties,
        ];

        $after = [
            'name' => $validated['name'],
            'head_title' => $validated['head_title'],
            'duties' => $duties,
        ];

        $unit->update($after);

        KpiActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'update_unit',
            'subject_type' => KpiUnit::class,
            'subject_id' => $unit->id,
            'before' => $before,
            'after' => $after,
            'ip' => $request->ip(),
        ]);

        return back()->with('success', "Data unit {$unit->code} ({$unit->name}) berhasil diperbarui.");
    }
}
