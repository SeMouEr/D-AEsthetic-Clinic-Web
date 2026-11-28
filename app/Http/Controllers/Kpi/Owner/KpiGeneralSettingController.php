<?php

namespace App\Http\Controllers\Kpi\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kpi\Owner\GeneralSettingRequest;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KpiGeneralSettingController extends Controller
{
    public function index(): View
    {
        $settings = [
            'brand_name' => KpiSetting::get('brand_name', "D'Aesthetic Clinic by dr. Eny"),
            'owner_real_name' => KpiSetting::get('owner_real_name', 'dr. Ummi Hani'),
            'city' => KpiSetting::get('city', 'Batam'),
            'cap_max_achievement' => (float) KpiSetting::get('cap_max_achievement', 1.2),
            'threshold_almost_achieved' => (float) KpiSetting::get('threshold_almost_achieved', 0.85),
            'threshold_needs_attention' => (float) KpiSetting::get('threshold_needs_attention', 0.70),
            'min_unit_score_for_bonus' => (float) KpiSetting::get('min_unit_score_for_bonus', 1.0),
        ];

        return view('pages.kpi.kelola.setting', [
            'settings' => $settings,
        ]);
    }

    public function update(GeneralSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $before = [];
        foreach ($validated as $key => $val) {
            $before[$key] = KpiSetting::get($key);
            KpiSetting::updateOrCreate(
                ['key' => $key],
                ['value' => ['value' => $val]]
            );
        }

        KpiActivityLog::create([
            'user_id' => auth()->id(),
            'action' => 'update_general_settings',
            'subject_type' => KpiSetting::class,
            'subject_id' => 0,
            'before' => $before,
            'after' => $validated,
            'ip' => $request->ip(),
        ]);

        return back()->with('success', 'Pengaturan umum KPI berhasil diperbarui.');
    }
}
