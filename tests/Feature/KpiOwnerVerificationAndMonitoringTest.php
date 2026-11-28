<?php

namespace Tests\Feature;

use App\Enums\Kpi\RealizationStatus;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use Database\Seeders\Kpi\KpiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiOwnerVerificationAndMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $customer;

    private User $karyawanFO;

    private KpiPeriod $period;

    private KpiUnit $unitFO;

    private KpiUnit $unitMedis;

    private KpiUnit $unitBeautician;

    private KpiUnit $unitMarketing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KpiSeeder::class);

        $this->owner = User::factory()->create([
            'role' => User::ROLE_OWNER,
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->customer = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'status' => 'active',
        ]);

        $this->period = KpiPeriod::where('year', 2027)->firstOrFail();
        $this->unitFO = KpiUnit::where('code', 'U3')->firstOrFail();
        $this->unitMedis = KpiUnit::where('code', 'U1')->firstOrFail();
        $this->unitBeautician = KpiUnit::where('code', 'U2')->firstOrFail();
        $this->unitMarketing = KpiUnit::where('code', 'U4')->firstOrFail();

        $this->karyawanFO = User::factory()->create([
            'role' => User::ROLE_KARYAWAN,
            'status' => 'active',
            'must_change_password' => false,
        ]);

        KpiEmployeeProfile::create([
            'user_id' => $this->karyawanFO->id,
            'unit_id' => $this->unitFO->id,
            'position' => 'Front Office Staff',
            'is_unit_head' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Test 1: Otorisasi ketat (hanya owner yang dapat mengakses verifikasi, monitoring, rekap)
     */
    public function test_only_owner_can_access_verification_monitoring_and_rekap(): void
    {
        // 1. Guest -> redirect login
        $this->get(route('kpi.kelola.verifikasi'))->assertRedirect(route('login'));
        $this->get(route('kpi.kelola.monitoring'))->assertRedirect(route('login'));
        $this->get(route('kpi.kelola.rekap'))->assertRedirect(route('login'));

        // 2. Admin & Customer -> 403
        $this->actingAs($this->admin)->get(route('kpi.kelola.verifikasi'))->assertStatus(403);
        $this->actingAs($this->admin)->get(route('kpi.kelola.monitoring'))->assertStatus(403);
        $this->actingAs($this->admin)->get(route('kpi.kelola.rekap'))->assertStatus(403);

        $this->actingAs($this->customer)->get(route('kpi.kelola.verifikasi'))->assertStatus(403);

        // 3. Karyawan -> 403
        $this->actingAs($this->karyawanFO)->get(route('kpi.kelola.verifikasi'))->assertStatus(403);
        $this->actingAs($this->karyawanFO)->get(route('kpi.kelola.monitoring'))->assertStatus(403);
        $this->actingAs($this->karyawanFO)->get(route('kpi.kelola.rekap'))->assertStatus(403);

        // 4. Owner -> 200 OK
        $this->actingAs($this->owner)->get(route('kpi.kelola.verifikasi'))->assertOk();
        $this->actingAs($this->owner)->get(route('kpi.kelola.monitoring'))->assertOk();
        $this->actingAs($this->owner)->get(route('kpi.kelola.rekap'))->assertOk();
    }

    /**
     * Test 2: Owner dapat menyetujui pengajuan realisasi (Status -> TERVERIFIKASI)
     */
    public function test_owner_can_approve_realization(): void
    {
        $indicator = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitFO->id)
            ->firstOrFail();

        $realization = KpiRealization::create([
            'indicator_id' => $indicator->id,
            'quarter' => 1,
            'value' => 75.0,
            'status' => RealizationStatus::DIAJUKAN,
            'input_by' => $this->karyawanFO->id,
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.verifikasi.approve', $realization));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $realization->refresh();
        $this->assertSame(RealizationStatus::TERVERIFIKASI, $realization->status);
        $this->assertSame($this->owner->id, $realization->verified_by);
        $this->assertNotNull($realization->verified_at);

        // Tercatat di KpiActivityLog
        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'verify_approve',
            'subject_id' => $realization->id,
        ]);
    }

    /**
     * Test 3: Owner menolak realisasi (alasan wajib)
     */
    public function test_owner_reject_requires_reason(): void
    {
        $indicator = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitFO->id)
            ->firstOrFail();

        $realization = KpiRealization::create([
            'indicator_id' => $indicator->id,
            'quarter' => 1,
            'value' => 50.0,
            'status' => RealizationStatus::DIAJUKAN,
            'input_by' => $this->karyawanFO->id,
            'submitted_at' => now(),
        ]);

        // Coba tolak tanpa alasan -> validation error
        $failedResponse = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.verifikasi.reject', $realization), [
                'reject_reason' => '',
            ]);

        $failedResponse->assertSessionHasErrors('reject_reason');
        $realization->refresh();
        $this->assertSame(RealizationStatus::DIAJUKAN, $realization->status);

        // Tolak dengan alasan valid
        $successResponse = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.verifikasi.reject', $realization), [
                'reject_reason' => 'Data rekonsiliasi belum dilampirkan.',
            ]);

        $successResponse->assertRedirect();
        $successResponse->assertSessionHas('success');

        $realization->refresh();
        $this->assertSame(RealizationStatus::DITOLAK, $realization->status);
        $this->assertSame('Data rekonsiliasi belum dilampirkan.', $realization->reject_reason);
        $this->assertSame($this->owner->id, $realization->verified_by);

        // Tercatat di activity log
        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'verify_reject',
            'subject_id' => $realization->id,
        ]);
    }

    /**
     * Test 4: Owner dapat mengoreksi nilai realisasi dengan catatan
     */
    public function test_owner_can_correct_realization_with_notes(): void
    {
        $indicator = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitFO->id)
            ->firstOrFail();

        $realization = KpiRealization::create([
            'indicator_id' => $indicator->id,
            'quarter' => 1,
            'value' => 100.0,
            'status' => RealizationStatus::DIAJUKAN,
            'input_by' => $this->karyawanFO->id,
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.verifikasi.correct', $realization), [
                'value' => 90.0,
                'notes' => 'Koreksi berdasarkan bukti fisik billing kasir.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $realization->refresh();
        $this->assertEquals(90.0, (float) $realization->value);
        $this->assertSame(RealizationStatus::TERVERIFIKASI, $realization->status);
        $this->assertSame('Koreksi berdasarkan bukti fisik billing kasir.', $realization->notes);
        $this->assertSame($this->owner->id, $realization->verified_by);

        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'verify_correct',
            'subject_id' => $realization->id,
        ]);
    }

    /**
     * Test 5: Setujui massal per lembar (Bulk Approve)
     */
    public function test_owner_can_bulk_approve_sheet(): void
    {
        $indicators = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitFO->id)
            ->take(3)
            ->get();

        foreach ($indicators as $ind) {
            KpiRealization::create([
                'indicator_id' => $ind->id,
                'quarter' => 1,
                'value' => 80.0,
                'status' => RealizationStatus::DIAJUKAN,
                'input_by' => $this->karyawanFO->id,
                'submitted_at' => now(),
            ]);
        }

        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.verifikasi.bulk-approve'), [
                'period_id' => $this->period->id,
                'quarter' => 1,
                'unit_id' => $this->unitFO->id,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $approvedCount = KpiRealization::whereIn('indicator_id', $indicators->pluck('id'))
            ->where('quarter', 1)
            ->where('status', RealizationStatus::TERVERIFIKASI)
            ->count();

        $this->assertSame(3, $approvedCount);
    }

    /**
     * Test 6: Owner melakukan input langsung terverifikasi
     */
    public function test_owner_direct_input_is_immediately_verified(): void
    {
        $indicator = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitFO->id)
            ->firstOrFail();

        $response = $this->actingAs($this->owner)
            ->post(route('kpi.kelola.verifikasi.direct-input'), [
                'indicator_id' => $indicator->id,
                'quarter' => 1,
                'value' => 95.5,
                'notes' => 'Input langsung hasil audit owner.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $realization = KpiRealization::where('indicator_id', $indicator->id)
            ->where('quarter', 1)
            ->firstOrFail();

        $this->assertEquals(95.5, (float) $realization->value);
        $this->assertSame(RealizationStatus::TERVERIFIKASI, $realization->status);
        $this->assertSame($this->owner->id, $realization->input_by);
        $this->assertSame($this->owner->id, $realization->verified_by);

        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'owner_direct_input',
            'subject_id' => $realization->id,
        ]);
    }

    /**
     * Test 7: Monitoring Klinik menghitung agregasi 5 indikator otomatis dari unit
     */
    public function test_monitoring_clinic_aggregates_5_indicators_from_units(): void
    {
        // Setup unit indicators supporting clinic #8 (Kunjungan Pasien)
        // Medis (U1 ind #2) dan Beautician (U2 ind #3) menyokong klinik #8
        $medisInd2 = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitMedis->id)
            ->where('number', 2)
            ->firstOrFail();

        $beauticianInd5 = KpiIndicator::where('period_id', $this->period->id)
            ->where('unit_id', $this->unitBeautician->id)
            ->where('number', 5)
            ->firstOrFail();

        KpiRealization::updateOrCreate(
            ['indicator_id' => $medisInd2->id, 'quarter' => 1, 'employee_user_id' => null],
            ['value' => 600.0, 'status' => RealizationStatus::TERVERIFIKASI]
        );

        KpiRealization::updateOrCreate(
            ['indicator_id' => $beauticianInd5->id, 'quarter' => 1, 'employee_user_id' => null],
            ['value' => 987.0, 'status' => RealizationStatus::TERVERIFIKASI]
        );

        $response = $this->actingAs($this->owner)->get(route('kpi.kelola.monitoring', ['quarter' => 1]));
        $response->assertOk();
        $response->assertViewHas('clinicRows');

        $clinicRows = $response->viewData('clinicRows');
        $row8 = $clinicRows->firstWhere('indicator.number', 8);

        $this->assertNotNull($row8);
        $this->assertTrue($row8->isAutoFromUnit);
        // SUM: 600 + 987 = 1587
        $this->assertEquals(1587.0, (float) $row8->realizationQ);
    }

    /**
     * Test 8: Rekapitulasi menghitung rata-rata skor 6 unit kerja (AVERAGE U1..U6)
     */
    public function test_rekap_calculates_average_unit_score_properly(): void
    {
        $response = $this->actingAs($this->owner)->get(route('kpi.kelola.rekap', ['quarter' => 1]));

        $response->assertOk();
        $response->assertViewHas(['clinicScore', 'unitScores', 'averageUnitScore', 'rankings']);

        $unitScores = $response->viewData('unitScores');
        $avgScore = $response->viewData('averageUnitScore');

        $this->assertSame(6, $unitScores->count());
        $calculatedAvg = round($unitScores->sum(fn ($u) => $u->score->finalScore) / 6, 4);
        $this->assertEquals($calculatedAvg, (float) $avgScore);

        $rankings = $response->viewData('rankings');
        $this->assertNotEmpty($rankings);
    }
}
