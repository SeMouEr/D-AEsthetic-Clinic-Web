<?php

namespace Tests\Feature;

use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\SourceCode;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRevenueEntry;
use App\Models\Kpi\KpiRewardOverride;
use App\Models\Kpi\KpiRewardPosition;
use App\Models\User;
use App\Services\Kpi\KpiPeriodLifecycleService;
use App\Services\Kpi\KpiRewardCalculationService;
use App\Services\Kpi\RewardCalculator;
use Database\Seeders\Kpi\KpiDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiOwnerRewardTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $karyawanFO;

    private User $karyawanMedis;

    private KpiPeriod $period;

    private User $karyawanPerawat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(KpiDemoSeeder::class);

        $this->owner = User::where('email', 'owner@example.com')->firstOrFail();

        $this->admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => 'active',
            'must_change_password' => false,
        ]);

        $this->karyawanFO = User::where('email', 'fo.u3@clinic.com')->firstOrFail();
        $this->karyawanMedis = User::where('email', 'dokter.u1@clinic.com')->firstOrFail();
        $this->karyawanPerawat = User::where('email', 'beautician.perawat@clinic.com')->firstOrFail();
        $this->period = KpiPeriod::where('year', 2027)->firstOrFail();
    }

    /**
     * Test otorisasi akses halaman reward kelola (khusus owner) & halaman reward saya.
     */
    public function test_authorization_matrix_for_reward_pages(): void
    {
        // 1. Owner can access kelola.reward
        $resOwner = $this->actingAs($this->owner)->get(route('kpi.kelola.reward'));
        $resOwner->assertOk()
            ->assertViewIs('pages.kpi.kelola.reward')
            ->assertSee('Kelola Reward');

        // 2. Karyawan is forbidden 403 on kelola.reward
        $resKaryawan = $this->actingAs($this->karyawanFO)->get(route('kpi.kelola.reward'));
        $resKaryawan->assertForbidden();

        // 3. Admin is forbidden 403 on kelola.reward & reward
        $resAdminKelola = $this->actingAs($this->admin)->get(route('kpi.kelola.reward'));
        $resAdminKelola->assertForbidden();

        $resAdminReward = $this->actingAs($this->admin)->get(route('kpi.reward'));
        $resAdminReward->assertForbidden();

        // 4. Karyawan can access personal reward page
        $resReward = $this->actingAs($this->karyawanFO)->get(route('kpi.reward'));
        $resReward->assertOk()
            ->assertViewIs('pages.kpi.reward')
            ->assertSee('Tunjangan Kinerja');
    }

    /**
     * Test tiga skenario status bonus tim:
     * 1. Tidak cair (omzet realisasi < target)
     * 2. Cair sebagian (omzet realisasi >= target, tapi ada unit < min_unit_score)
     * 3. Cair penuh (omzet realisasi >= target, dan seluruh 6 unit >= min_unit_score)
     */
    public function test_three_scenarios_of_team_bonus_status(): void
    {
        $calculator = new RewardCalculator;

        $employees = [
            [
                'user_id' => 10,
                'name' => 'Staf Test',
                'unit_code' => 'U3',
                'position_title' => 'Staf Front Office',
                'qualification' => 'non_medis',
                'score' => 1.05,
                'predicate' => 'Sangat Baik',
                'allowance_cap_idr' => 1000000,
                'bonus_points' => 1.5,
            ],
        ];

        // Skenario 1: Tidak cair (Realisasi 300 < Target 330)
        $res1 = $calculator->calculateReward(
            quarter: 1,
            targetRevenueQ: 330.0,
            realizationRevenueQ: 300.0,
            unitScores: ['U1' => 1.1, 'U2' => 1.0, 'U3' => 1.05, 'U4' => 1.0, 'U5' => 1.0, 'U6' => 1.0],
            employees: $employees,
            minUnitScore: 1.00
        );

        $this->assertEquals('Tidak cair', $res1->bonusStatus);
        $this->assertEquals(0, $res1->poolBonusIdr);
        $this->assertFalse($res1->isRevenueAchieved);
        // Tunjangan tetap cair penuh sesuai predikat!
        $this->assertEquals(1000000, $res1->employeeRewards[0]->allowanceIdr);
        $this->assertEquals(0, $res1->employeeRewards[0]->bonusShareIdr);

        // Skenario 2: Cair sebagian (Realisasi 350 >= Target 330, tetapi U4 skor 0.95 < 1.0)
        $res2 = $calculator->calculateReward(
            quarter: 1,
            targetRevenueQ: 330.0,
            realizationRevenueQ: 350.0,
            unitScores: ['U1' => 1.1, 'U2' => 1.0, 'U3' => 1.05, 'U4' => 0.95, 'U5' => 1.0, 'U6' => 1.0],
            employees: $employees,
            minUnitScore: 1.00,
            bonusPercentRevenue: 0.02,
            bonusPercentExcess: 0.10,
            partialShareFactor: 0.50
        );

        $this->assertEquals('Cair sebagian', $res2->bonusStatus);
        $this->assertTrue($res2->isRevenueAchieved);
        $this->assertFalse($res2->allUnitsMetMinScore);
        // Pool: (350 * 0.02 + 20 * 0.10) * 0.50 = (7 + 2) * 0.50 = 4.5 juta = Rp 4.500.000
        $this->assertEquals(4500000, $res2->poolBonusIdr);
        $this->assertEquals(4500000, $res2->employeeRewards[0]->bonusShareIdr);

        // Skenario 3: Cair penuh (Realisasi 350 >= Target 330, seluruh unit >= 1.0)
        $res3 = $calculator->calculateReward(
            quarter: 1,
            targetRevenueQ: 330.0,
            realizationRevenueQ: 350.0,
            unitScores: ['U1' => 1.1, 'U2' => 1.0, 'U3' => 1.05, 'U4' => 1.02, 'U5' => 1.0, 'U6' => 1.0],
            employees: $employees,
            minUnitScore: 1.00,
            bonusPercentRevenue: 0.02,
            bonusPercentExcess: 0.10,
            partialShareFactor: 0.50
        );

        $this->assertEquals('Cair penuh', $res3->bonusStatus);
        $this->assertTrue($res3->isRevenueAchieved);
        $this->assertTrue($res3->allUnitsMetMinScore);
        // Pool: (350 * 0.02 + 20 * 0.10) * 1.0 = 9.0 juta = Rp 9.000.000
        $this->assertEquals(9000000, $res3->poolBonusIdr);
        $this->assertEquals(9000000, $res3->employeeRewards[0]->bonusShareIdr);
    }

    /**
     * Test zero-leak bonus allocation (total bagian bonus semua karyawan = pool bonus tepat, tanpa kebocoran pembulatan).
     */
    public function test_zero_leak_pool_bonus_allocation_with_rounding_reconciliation(): void
    {
        $calculator = new RewardCalculator;

        // 3 karyawan dengan poin yang menghasilkan pembagian desimal tidak bulat
        $employees = [
            [
                'user_id' => 1,
                'name' => 'Karyawan A',
                'unit_code' => 'U1',
                'position_title' => 'Staf 1',
                'qualification' => 'non_medis',
                'score' => 1.0,
                'predicate' => 'Baik', // factor 0.75 -> weighted 1.5 * 0.75 = 1.125
                'allowance_cap_idr' => 1000000,
                'bonus_points' => 1.5,
            ],
            [
                'user_id' => 2,
                'name' => 'Karyawan B',
                'unit_code' => 'U2',
                'position_title' => 'Staf 2',
                'qualification' => 'non_medis',
                'score' => 1.0,
                'predicate' => 'Cukup', // factor 0.50 -> weighted 2.0 * 0.50 = 1.000
                'allowance_cap_idr' => 1000000,
                'bonus_points' => 2.0,
            ],
            [
                'user_id' => 3,
                'name' => 'Karyawan C',
                'unit_code' => 'U3',
                'position_title' => 'Staf 3',
                'qualification' => 'non_medis',
                'score' => 1.0,
                'predicate' => 'Sangat Baik', // factor 1.00 -> weighted 2.5 * 1.0 = 2.500
                'allowance_cap_idr' => 1000000,
                'bonus_points' => 2.5,
            ],
        ];

        // Misalkan pool bonus = Rp 10.000.001 (ganjil)
        $target = 300.0;
        $realization = 350.0; // Cair penuh

        $res = $calculator->calculateReward(
            quarter: 1,
            targetRevenueQ: $target,
            realizationRevenueQ: $realization,
            unitScores: ['U1' => 1.0, 'U2' => 1.0, 'U3' => 1.0, 'U4' => 1.0, 'U5' => 1.0, 'U6' => 1.0],
            employees: $employees,
            minUnitScore: 1.00,
            bonusPercentRevenue: 0.02,
            bonusPercentExcess: 0.10
        );

        $pool = $res->poolBonusIdr;
        $sumAllocated = 0;
        foreach ($res->employeeRewards as $emp) {
            $sumAllocated += $emp->bonusShareIdr;
        }

        $this->assertGreaterThan(0, $pool);
        $this->assertEquals($pool, $sumAllocated, 'Alokasi bonus tim harus zero-leak (SUM === poolBonusIdr).');
    }

    /**
     * Test predikat Kurang menghasilkan faktor = 0, tunjangan = 0, dan bagian bonus = 0.
     */
    public function test_predicate_kurang_results_in_zero_reward(): void
    {
        $calculator = new RewardCalculator;

        $employees = [
            [
                'user_id' => 1,
                'name' => 'Staf Kurang',
                'unit_code' => 'U1',
                'position_title' => 'Staf Medis',
                'qualification' => 'perawat_bidan',
                'score' => 0.50,
                'predicate' => 'Kurang',
                'allowance_cap_idr' => 2250000,
                'bonus_points' => 2.5,
            ],
        ];

        $res = $calculator->calculateReward(
            quarter: 1,
            targetRevenueQ: 300.0,
            realizationRevenueQ: 350.0, // bonus cair
            unitScores: ['U1' => 0.5, 'U2' => 1.0, 'U3' => 1.0, 'U4' => 1.0, 'U5' => 1.0, 'U6' => 1.0],
            employees: $employees
        );

        $emp = $res->employeeRewards[0];
        $this->assertEquals(0.0, $emp->predicateFactor);
        $this->assertEquals(0, $emp->allowanceIdr);
        $this->assertEquals(0.0, $emp->weightedBonusPoints);
        $this->assertEquals(0, $emp->bonusShareIdr);
        $this->assertEquals(0, $emp->totalRewardIdr);
    }

    /**
     * Test KTD Infus manual menghasilkan faktor = 0, tunjangan = 0, dan bonus = 0.
     */
    public function test_ktd_infus_override_forces_zero_factor_and_zero_reward(): void
    {
        $calculator = new RewardCalculator;

        $employees = [
            [
                'user_id' => 1,
                'name' => 'Perawat Medis',
                'unit_code' => 'U1',
                'position_title' => 'Perawat Medis',
                'qualification' => 'perawat_bidan',
                'score' => 1.10,
                'predicate' => 'Sangat Baik',
                'allowance_cap_idr' => 2250000,
                'bonus_points' => 2.5,
                'has_ktd_infus' => true, // Flag KTD Infus dari Override
                'override_note' => 'KTD Infus bengkak pada pasien X',
            ],
        ];

        $res = $calculator->calculateReward(
            quarter: 1,
            targetRevenueQ: 300.0,
            realizationRevenueQ: 350.0,
            unitScores: ['U1' => 1.1, 'U2' => 1.0, 'U3' => 1.0, 'U4' => 1.0, 'U5' => 1.0, 'U6' => 1.0],
            employees: $employees
        );

        $emp = $res->employeeRewards[0];
        $this->assertEquals(0.0, $emp->predicateFactor);
        $this->assertEquals(0, $emp->allowanceIdr);
        $this->assertEquals(0.0, $emp->weightedBonusPoints);
        $this->assertEquals(0, $emp->bonusShareIdr);
        $this->assertEquals(0, $emp->totalRewardIdr);
        $this->assertStringContainsString('KTD Infus', $emp->overrideNote);
    }

    /**
     * Test override hak bonus tim hangus (forfeit team bonus):
     * Tunjangan kinerja tetap cair sesuai predikat, namun bonus tim menjadi 0.
     */
    public function test_forfeit_team_bonus_override_cancels_bonus_while_keeping_allowance(): void
    {
        $calculator = new RewardCalculator;

        $employees = [
            [
                'user_id' => 1,
                'name' => 'Staf Pelanggaran SOP',
                'unit_code' => 'U3',
                'position_title' => 'Front Office',
                'qualification' => 'non_medis',
                'score' => 1.0,
                'predicate' => 'Sangat Baik', // factor 1.0
                'allowance_cap_idr' => 1000000,
                'bonus_points' => 1.5,
                'forfeit_team_bonus' => true,
                'override_note' => 'Pelanggaran SOP penerimaan kasir',
            ],
            [
                'user_id' => 2,
                'name' => 'Staf Teladan',
                'unit_code' => 'U4',
                'position_title' => 'Marketing',
                'qualification' => 'non_medis',
                'score' => 1.0,
                'predicate' => 'Sangat Baik',
                'allowance_cap_idr' => 1500000,
                'bonus_points' => 2.0,
                'forfeit_team_bonus' => false,
            ],
        ];

        $res = $calculator->calculateReward(
            quarter: 1,
            targetRevenueQ: 300.0,
            realizationRevenueQ: 350.0,
            unitScores: ['U1' => 1.0, 'U2' => 1.0, 'U3' => 1.0, 'U4' => 1.0, 'U5' => 1.0, 'U6' => 1.0],
            employees: $employees
        );

        $empForfeited = $res->employeeRewards[0];
        $this->assertEquals(1.0, $empForfeited->predicateFactor);
        $this->assertEquals(1000000, $empForfeited->allowanceIdr, 'Tunjangan tetap cair!');
        $this->assertEquals(0.0, $empForfeited->weightedBonusPoints, 'Poin bonus jadi 0!');
        $this->assertEquals(0, $empForfeited->bonusShareIdr, 'Bagian bonus jadi 0!');
        $this->assertEquals(1000000, $empForfeited->totalRewardIdr);

        $empNormal = $res->employeeRewards[1];
        $this->assertGreaterThan(0, $empNormal->bonusShareIdr);
    }

    /**
     * Test alur penyimpanan dan penghapusan override oleh Owner tercatat di database dan activity log.
     */
    public function test_owner_can_store_and_destroy_override_with_activity_log(): void
    {
        // 1. Simpan override KTD infus
        $response = $this->actingAs($this->owner)->post(route('kpi.kelola.reward.override'), [
            'period_id' => $this->period->id,
            'quarter' => 1,
            'type' => 'ktd_infus',
            'employee_user_id' => $this->karyawanPerawat->id,
            'reason' => 'Insiden infus bengkak tanggal 12 Februari',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('kpi_reward_overrides', [
            'period_id' => $this->period->id,
            'quarter' => 1,
            'type' => 'ktd_infus',
            'employee_user_id' => $this->karyawanPerawat->id,
            'reason' => 'Insiden infus bengkak tanggal 12 Februari',
            'set_by' => $this->owner->id,
        ]);

        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'store_reward_override',
        ]);

        $override = KpiRewardOverride::where('employee_user_id', $this->karyawanPerawat->id)->firstOrFail();

        // 2. Batalkan/hapus override
        $resDelete = $this->actingAs($this->owner)->delete(route('kpi.kelola.reward.override.destroy', $override));
        $resDelete->assertRedirect();

        $this->assertDatabaseMissing('kpi_reward_overrides', [
            'id' => $override->id,
        ]);

        $this->assertDatabaseHas('kpi_activity_logs', [
            'user_id' => $this->owner->id,
            'action' => 'destroy_reward_override',
        ]);
    }

    /**
     * Test pemilik/owner TIDAK masuk ke dalam tabel per karyawan dan karyawan hanya melihat miliknya sendiri.
     */
    public function test_owner_not_in_employee_table_and_employee_sees_only_own_reward(): void
    {
        // 1. Owner membuka kelola.reward
        $resOwner = $this->actingAs($this->owner)->get(route('kpi.kelola.reward', ['quarter' => 1]));
        $resOwner->assertOk();

        // Nama owner (dr. Ummi Hani) tidak boleh muncul sebagai penerima alokasi tunjangan/bonus
        $calculation = $resOwner->viewData('calculation');
        $this->assertNotNull($calculation);

        $ownerInRewards = collect($calculation->employeeRewards)->firstWhere('userId', $this->owner->id);
        $this->assertNull($ownerInRewards, 'Owner tidak boleh masuk tabel reward karyawan!');

        // 2. Karyawan FO membuka reward.blade.php
        $resKaryawan = $this->actingAs($this->karyawanFO)->get(route('kpi.reward', ['quarter' => 1]));
        $resKaryawan->assertOk();

        // Karyawan melihat namanya sendiri
        $resKaryawan->assertSee($this->karyawanFO->name);
        // Karyawan TIDAK boleh melihat tabel rekap seluruh karyawan atau nama staf lain
        $resKaryawan->assertDontSee($this->karyawanMedis->name);
    }

    /**
     * Test persentase total reward terhadap pendapatan TW tampil benar.
     */
    public function test_total_reward_percentage_of_revenue_calculated_correctly(): void
    {
        $medisUnitId = $this->karyawanMedis->kpiProfile->unit_id;

        // Bersihkan entri demo agar perhitungan murni dari data tes ini
        KpiRevenueEntry::where('period_id', $this->period->id)->delete();

        // Masukkan entri pendapatan bulanan pada periode 2027
        KpiRevenueEntry::create([
            'period_id' => $this->period->id,
            'unit_id' => $medisUnitId,
            'month' => 1,
            'source_code' => SourceCode::DOKTER->value,
            'amount_idr' => 100000000, // 100 jt
            'entered_by' => $this->karyawanMedis->id,
        ]);

        KpiRevenueEntry::create([
            'period_id' => $this->period->id,
            'unit_id' => $medisUnitId,
            'month' => 2,
            'source_code' => SourceCode::DOKTER->value,
            'amount_idr' => 150000000, // 150 jt
            'entered_by' => $this->karyawanMedis->id,
        ]);

        KpiRevenueEntry::create([
            'period_id' => $this->period->id,
            'unit_id' => $medisUnitId,
            'month' => 3,
            'source_code' => SourceCode::DOKTER->value,
            'amount_idr' => 150000000, // 150 jt
            'entered_by' => $this->karyawanMedis->id,
        ]);

        // Total omzet TW 1 = 400 jt
        $service = app(KpiRewardCalculationService::class);
        $result = $service->calculateForPeriodAndQuarter($this->period, 1);

        $this->assertEquals(400.0, $result['revenueRealizationQ']);
        $this->assertGreaterThan(0, $result['totalRewardIdr']);

        $expectedPercentage = round(($result['totalRewardIdr'] / (400.0 * 1000000.0)) * 100, 2);
        $this->assertEquals($expectedPercentage, $result['totalRewardPercentageOfRevenue']);
    }

    /**
     * Test owner dapat update parameter reward dan posisi jabatan.
     */
    public function test_owner_can_update_parameters_and_positions(): void
    {
        // 1. Update parameters
        $resParam = $this->actingAs($this->owner)->put(route('kpi.kelola.reward.parameters'), [
            'period_id' => $this->period->id,
            'bonus_percent_revenue' => 0.025,
            'bonus_percent_excess' => 0.12,
            'min_unit_score' => 1.05,
            'partial_share' => 0.60,
        ]);

        $resParam->assertRedirect();
        $this->assertDatabaseHas('kpi_reward_parameters', [
            'period_id' => $this->period->id,
            'bonus_percent_revenue' => 0.025,
            'bonus_percent_excess' => 0.12,
            'min_unit_score' => 1.05,
            'partial_share' => 0.60,
        ]);

        // 2. Update position
        $pos = KpiRewardPosition::where('period_id', $this->period->id)->firstOrFail();
        $resPos = $this->actingAs($this->owner)->put(route('kpi.kelola.reward.positions'), [
            'period_id' => $this->period->id,
            'positions' => [
                [
                    'id' => $pos->id,
                    'allowance_cap_idr' => 2000000,
                    'bonus_points' => 2.5,
                ],
            ],
        ]);

        $resPos->assertRedirect();
        $this->assertDatabaseHas('kpi_reward_positions', [
            'id' => $pos->id,
            'allowance_cap_idr' => 2000000,
            'bonus_points' => 2.5,
        ]);
    }

    /**
     * Test multi-tahun: kalkulasi reward memakai plafon & poin jabatan sesuai periode yang dipilih (anti-bocor antar tahun).
     */
    public function test_multi_year_reward_calculation_isolates_position_caps_by_period(): void
    {
        $lifecycle = app(KpiPeriodLifecycleService::class);
        $period2028 = $lifecycle->createPeriod(
            attributes: ['year' => 2028, 'status' => PeriodStatus::BERJALAN->value],
            sourcePeriod: $this->period,
            actorId: $this->owner->id
        );

        // Pastikan plafon 2027 tetap 3.000.000 (DOKTER), lalu naikkan plafon 2028 jadi 4.500.000 (4.0 poin)
        $docPos2027 = KpiRewardPosition::where('period_id', $this->period->id)
            ->where('code', 'DOKTER')
            ->firstOrFail();
        $docPos2028 = KpiRewardPosition::where('period_id', $period2028->id)
            ->where('code', 'DOKTER')
            ->firstOrFail();

        $docPos2028->update([
            'allowance_cap_idr' => 4500000,
            'bonus_points' => 4.0,
        ]);

        // Profil dokter masih tertaut ke ID posisi tahun 2027
        $docProfile = $this->karyawanMedis->kpiProfile;
        $docProfile->update(['reward_position_id' => $docPos2027->id]);

        $service = app(KpiRewardCalculationService::class);

        // Saat menghitung Tahun 2028 -> wajib membaca plafon & poin 2028 (4.500.000 & 4.0)
        $res2028 = $service->calculateForPeriodAndQuarter($period2028, 1);
        $docReward2028 = collect($res2028['calculation']->employeeRewards)->firstWhere('userId', $this->karyawanMedis->id);
        $this->assertNotNull($docReward2028);
        $this->assertSame(4500000, $docReward2028->allowanceCapIdr);
        $this->assertSame(4.0, $docReward2028->baseBonusPoints);

        // Sekarang ubah profil dokter agar tertaut ke ID posisi tahun 2028, lalu hitung ulang Tahun 2027
        $docProfile->update(['reward_position_id' => $docPos2028->id]);

        // Saat menghitung Tahun 2027 -> wajib tetap memakai plafon 2027, tidak ikut naik ke 2028!
        $res2027 = $service->calculateForPeriodAndQuarter($this->period, 1);
        $docReward2027 = collect($res2027['calculation']->employeeRewards)->firstWhere('userId', $this->karyawanMedis->id);
        $this->assertNotNull($docReward2027);
        $this->assertSame((int) $docPos2027->allowance_cap_idr, $docReward2027->allowanceCapIdr);
        $this->assertSame((float) $docPos2027->bonus_points, $docReward2027->baseBonusPoints);

        // Halaman personal reward dokter untuk 2028 juga tampilkan plafon 4.500.000
        $this->actingAs($this->karyawanMedis)
            ->get(route('kpi.reward', ['period_id' => $period2028->id, 'quarter' => 1]))
            ->assertOk()
            ->assertSee('4.500.000');
    }
}
