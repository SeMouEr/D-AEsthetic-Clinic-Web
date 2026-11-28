<?php

namespace Tests\Feature;

use App\Enums\Kpi\Direction;
use App\Enums\Kpi\IndicatorScope;
use App\Enums\Kpi\Nature;
use App\Enums\Kpi\PeriodStatus;
use App\Enums\Kpi\Qualification;
use App\Enums\Kpi\RealizationStatus;
use App\Enums\Kpi\SourceCode;
use App\Models\Kpi\KpiActivityLog;
use App\Models\Kpi\KpiBeauticianFactor;
use App\Models\Kpi\KpiDistributionShare;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiIndicatorTarget;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiPeriodParameter;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiRevenueEntry;
use App\Models\Kpi\KpiRewardOverride;
use App\Models\Kpi\KpiRewardParameter;
use App\Models\Kpi\KpiRewardPosition;
use App\Models\Kpi\KpiSetting;
use App\Models\Kpi\KpiSheetApproval;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiSchemaAndModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_backed_enums_have_valid_values_and_helpers(): void
    {
        // 1. IndicatorScope
        $this->assertSame('clinic', IndicatorScope::CLINIC->value);
        $this->assertSame('unit', IndicatorScope::UNIT->value);
        $this->assertSame('individual', IndicatorScope::INDIVIDUAL->value);
        $this->assertSame('Klinik', IndicatorScope::CLINIC->label());

        // 2. Direction
        $this->assertSame('higher', Direction::HIGHER->value);
        $this->assertSame('lower', Direction::LOWER->value);
        $this->assertStringContainsString('Tinggi', Direction::HIGHER->label());

        // 3. Nature
        $this->assertSame('cumulative', Nature::CUMULATIVE->value);
        $this->assertSame('per_period', Nature::PER_PERIOD->value);

        // 4. RealizationStatus
        $this->assertSame('draft', RealizationStatus::DRAFT->value);
        $this->assertSame('diajukan', RealizationStatus::DIAJUKAN->value);
        $this->assertSame('terverifikasi', RealizationStatus::TERVERIFIKASI->value);
        $this->assertSame('ditolak', RealizationStatus::DITOLAK->value);
        $this->assertNotEmpty(RealizationStatus::TERVERIFIKASI->badgeClass());

        // 5. SourceCode
        $this->assertSame('DOKTER', SourceCode::DOKTER->value);
        $this->assertSame('U1', SourceCode::DOKTER->allowedUnitCode());
        $this->assertSame('U2', SourceCode::BEAUTICIAN->allowedUnitCode());
        $this->assertSame('U2', SourceCode::INFUS->allowedUnitCode());
        $this->assertSame('U3', SourceCode::FRONT_OFFICE->allowedUnitCode());
        $this->assertSame('U4', SourceCode::ONLINE->allowedUnitCode());

        // 6. Qualification
        $this->assertSame('non_medis', Qualification::NON_MEDIS->value);
        $this->assertSame('perawat', Qualification::PERAWAT->value);
        $this->assertSame('bidan', Qualification::BIDAN->value);
        $this->assertTrue(Qualification::PERAWAT->isMedical());
        $this->assertFalse(Qualification::NON_MEDIS->isMedical());

        // 7. PeriodStatus
        $this->assertSame('draft', PeriodStatus::DRAFT->value);
        $this->assertSame('berjalan', PeriodStatus::BERJALAN->value);
        $this->assertSame('ditetapkan', PeriodStatus::DITETAPKAN->value);
        $this->assertTrue(PeriodStatus::DITETAPKAN->isLocked());
        $this->assertFalse(PeriodStatus::BERJALAN->isLocked());
    }

    public function test_kpi_period_and_parameters_model_and_relations(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        $period = KpiPeriod::create([
            'year' => 2027,
            'label' => 'Periode KPI 2027',
            'active_quarter' => 1,
            'status' => PeriodStatus::BERJALAN,
            'set_by' => $owner->id,
            'set_at' => now(),
        ]);

        $this->assertInstanceOf(PeriodStatus::class, $period->status);
        $this->assertSame(PeriodStatus::BERJALAN, $period->status);
        $this->assertSame($owner->id, $period->setter->id);

        $param = KpiPeriodParameter::create([
            'period_id' => $period->id,
            'key' => 'revenue_last_year_million',
            'value' => 1300.0000,
            'note' => 'Contoh angka pendapatan',
            'is_example' => true,
        ]);

        $this->assertTrue($param->is_example);
        $this->assertEquals(1300.0000, $param->value);
        $this->assertSame($period->id, $param->period->id);
        $this->assertTrue($period->parameters->contains($param));
    }

    public function test_kpi_unit_and_employee_profile_relations(): void
    {
        $unit = KpiUnit::create([
            'code' => 'U2',
            'name' => 'Beautician / Terapis',
            'head_title' => 'Kepala Beautician',
            'sort' => 2,
            'is_active' => true,
            'has_individuals' => true,
            'duties' => ['Melakukan treatment wajah', 'Menjaga higienitas alat'],
        ]);

        $user = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $profile = KpiEmployeeProfile::create([
            'user_id' => $user->id,
            'unit_id' => $unit->id,
            'position' => 'Beautician Senior',
            'qualification' => Qualification::PERAWAT,
            'is_unit_head' => true,
            'is_active' => true,
        ]);

        $this->assertInstanceOf(Qualification::class, $profile->qualification);
        $this->assertSame(Qualification::PERAWAT, $profile->qualification);
        $this->assertTrue($profile->is_unit_head);

        // User -> kpiProfile relation test
        $this->assertNotNull($user->kpiProfile);
        $this->assertSame($profile->id, $user->kpiProfile->id);
        $this->assertSame($user->id, $profile->user->id);
        $this->assertSame($unit->id, $profile->unit->id);
        $this->assertTrue($unit->profiles->contains($profile));
    }

    public function test_kpi_indicator_target_and_realization_relations(): void
    {
        $period = KpiPeriod::factory()->create();
        $unit = KpiUnit::factory()->create(['code' => 'U1']);
        $employee = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $indicator = KpiIndicator::create([
            'period_id' => $period->id,
            'scope' => IndicatorScope::UNIT,
            'unit_id' => $unit->id,
            'qualification_scope' => 'all',
            'perspective' => 'Keuangan',
            'number' => 1,
            'name' => 'Pendapatan Layanan Medis',
            'source' => 'POS Kasir',
            'uom' => 'Juta Rp',
            'nature' => Nature::CUMULATIVE,
            'direction' => Direction::HIGHER,
            'weight' => 0.2500,
            'supports_clinic_numbers' => [1],
            'is_summable_to_clinic' => true,
        ]);

        $this->assertInstanceOf(IndicatorScope::class, $indicator->scope);
        $this->assertInstanceOf(Nature::class, $indicator->nature);
        $this->assertInstanceOf(Direction::class, $indicator->direction);
        $this->assertEquals(0.2500, $indicator->weight);
        $this->assertSame([1], $indicator->supports_clinic_numbers);

        $target = KpiIndicatorTarget::create([
            'indicator_id' => $indicator->id,
            'quarter' => 1,
            'mode' => 'share',
            'value' => 82.5000,
        ]);

        $this->assertSame($indicator->id, $target->indicator->id);
        $this->assertTrue($indicator->targets->contains($target));

        $realization = KpiRealization::create([
            'indicator_id' => $indicator->id,
            'employee_user_id' => $employee->id,
            'quarter' => 1,
            'value' => 85.0000,
            'status' => RealizationStatus::TERVERIFIKASI,
            'input_by' => $employee->id,
            'submitted_at' => now(),
            'verified_at' => now(),
        ]);

        $this->assertInstanceOf(RealizationStatus::class, $realization->status);
        $this->assertSame(RealizationStatus::TERVERIFIKASI, $realization->status);
        $this->assertSame($indicator->id, $realization->indicator->id);
        $this->assertSame($employee->id, $realization->employee->id);
        $this->assertTrue($indicator->realizations->contains($realization));
    }

    public function test_kpi_distribution_shares_and_beautician_factors(): void
    {
        $period = KpiPeriod::factory()->create();
        $clinicInd = KpiIndicator::factory()->clinic()->create(['period_id' => $period->id, 'number' => 1]);
        $unitInd = KpiIndicator::factory()->create(['period_id' => $period->id, 'number' => 1]);

        $share = KpiDistributionShare::create([
            'period_id' => $period->id,
            'clinic_indicator_id' => $clinicInd->id,
            'unit_indicator_id' => $unitInd->id,
            'share_percent' => 0.2500,
            'is_remainder' => false,
        ]);

        $this->assertEquals(0.2500, $share->share_percent);
        $this->assertSame($clinicInd->id, $share->clinicIndicator->id);
        $this->assertSame($unitInd->id, $share->unitIndicator->id);

        $factor = KpiBeauticianFactor::create([
            'period_id' => $period->id,
            'qualification' => Qualification::PERAWAT_BIDAN,
            'treatment_factor' => 0.9000,
            'infus_weight' => 1.0000,
        ]);

        $this->assertSame(Qualification::PERAWAT_BIDAN, $factor->qualification);
        $this->assertEquals(0.9000, $factor->treatment_factor);
        $this->assertEquals(1.0000, $factor->infus_weight);
    }

    public function test_kpi_revenue_entries_model_and_casts(): void
    {
        $period = KpiPeriod::factory()->create();
        $unit = KpiUnit::factory()->create(['code' => 'U3']);
        $employee = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $entry = KpiRevenueEntry::create([
            'period_id' => $period->id,
            'month' => 2,
            'source_code' => SourceCode::FRONT_OFFICE,
            'amount_idr' => 15500000,
            'unit_id' => $unit->id,
            'input_by' => $employee->id,
            'notes' => 'Penjualan OTC Front Office Februari',
        ]);

        $this->assertInstanceOf(SourceCode::class, $entry->source_code);
        $this->assertSame(SourceCode::FRONT_OFFICE, $entry->source_code);
        $this->assertSame(15500000, $entry->amount_idr);
        $this->assertSame($unit->id, $entry->unit->id);
    }

    public function test_kpi_settings_get_helper_and_casts(): void
    {
        KpiSetting::create([
            'key' => 'cap_max_achievement',
            'value' => ['value' => 1.2],
        ]);

        KpiSetting::create([
            'key' => 'owner_real_name',
            'value' => ['value' => 'dr. Ummi Hani'],
        ]);

        $this->assertEquals(1.2, KpiSetting::get('cap_max_achievement'));
        $this->assertSame('dr. Ummi Hani', KpiSetting::get('owner_real_name'));
        $this->assertSame('Default Kota', KpiSetting::get('non_existent_key', 'Default Kota'));
    }

    public function test_kpi_reward_parameters_positions_and_overrides(): void
    {
        $period = KpiPeriod::factory()->create();
        $unit = KpiUnit::factory()->create(['code' => 'U1']);
        $employee = User::factory()->create(['role' => User::ROLE_KARYAWAN]);
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        $rewardParam = KpiRewardParameter::create([
            'period_id' => $period->id,
            'bonus_percent_revenue' => 0.0200,
            'bonus_percent_excess' => 0.1000,
            'min_unit_score' => 1.0000,
            'partial_share' => 0.5000,
            'predicate_factors' => [
                'Sangat Baik' => 1.0,
                'Baik' => 0.75,
                'Cukup' => 0.5,
                'Kurang' => 0.0,
            ],
        ]);

        $this->assertEquals(0.0200, $rewardParam->bonus_percent_revenue);
        $this->assertEquals(1.0, $rewardParam->predicate_factors['Sangat Baik']);

        $position = KpiRewardPosition::create([
            'period_id' => $period->id,
            'code' => 'DOKTER',
            'title' => 'Dokter Pelaksana',
            'unit_id' => $unit->id,
            'allowance_cap_idr' => 3000000,
            'bonus_points' => 3.0,
        ]);

        $this->assertSame(3000000, $position->allowance_cap_idr);
        $this->assertEquals(3.0, $position->bonus_points);

        $override = KpiRewardOverride::create([
            'period_id' => $period->id,
            'quarter' => 1,
            'employee_user_id' => $employee->id,
            'unit_id' => $unit->id,
            'type' => 'forfeit_team_bonus',
            'reason' => 'Pelanggaran SOP berat',
            'set_by' => $owner->id,
        ]);

        $this->assertSame('forfeit_team_bonus', $override->type);
        $this->assertSame($owner->id, $override->setter->id);
    }

    public function test_kpi_sheet_approvals_and_activity_logs(): void
    {
        $period = KpiPeriod::factory()->create();
        $unit = KpiUnit::factory()->create(['code' => 'U1']);
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $employee = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        $approval = KpiSheetApproval::create([
            'period_id' => $period->id,
            'quarter' => 1,
            'unit_id' => $unit->id,
            'employee_user_id' => null,
            'agreed_by' => $employee->id,
            'agreed_at' => now(),
            'set_by' => $owner->id,
            'set_at' => now(),
            'note' => 'Disepakati pada rapat triwulan',
        ]);

        $this->assertSame($employee->id, $approval->agreedBy->id);
        $this->assertSame($owner->id, $approval->setBy->id);

        $log = KpiActivityLog::create([
            'user_id' => $owner->id,
            'action' => 'tetapkan_periode',
            'subject_type' => KpiPeriod::class,
            'subject_id' => $period->id,
            'before' => ['status' => 'berjalan'],
            'after' => ['status' => 'ditetapkan'],
            'ip' => '127.0.0.1',
        ]);

        $this->assertSame('tetapkan_periode', $log->action);
        $this->assertSame('ditetapkan', $log->after['status']);
    }

    public function test_unique_constraints_are_enforced_by_database(): void
    {
        $period = KpiPeriod::factory()->create();
        $unit = KpiUnit::factory()->create();
        $user = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        // 1. Unique user_id on kpi_employee_profiles
        KpiEmployeeProfile::create([
            'user_id' => $user->id,
            'unit_id' => $unit->id,
            'position' => 'Staf 1',
        ]);

        $this->expectException(QueryException::class);
        KpiEmployeeProfile::create([
            'user_id' => $user->id,
            'unit_id' => $unit->id,
            'position' => 'Staf 2 Duplikat',
        ]);
    }

    public function test_unique_constraint_on_indicator_targets(): void
    {
        $indicator = KpiIndicator::factory()->create();

        KpiIndicatorTarget::create([
            'indicator_id' => $indicator->id,
            'quarter' => 1,
            'mode' => 'manual',
            'value' => 100,
        ]);

        $this->expectException(QueryException::class);
        KpiIndicatorTarget::create([
            'indicator_id' => $indicator->id,
            'quarter' => 1,
            'mode' => 'manual',
            'value' => 120,
        ]);
    }

    public function test_unique_constraint_on_realizations(): void
    {
        $indicator = KpiIndicator::factory()->create();
        $user = User::factory()->create(['role' => User::ROLE_KARYAWAN]);

        KpiRealization::create([
            'indicator_id' => $indicator->id,
            'employee_user_id' => $user->id,
            'quarter' => 1,
            'value' => 90,
        ]);

        $this->expectException(QueryException::class);
        KpiRealization::create([
            'indicator_id' => $indicator->id,
            'employee_user_id' => $user->id,
            'quarter' => 1,
            'value' => 95,
        ]);
    }

    public function test_factories_with_states(): void
    {
        $period = KpiPeriod::factory()->locked()->create();
        $this->assertSame(PeriodStatus::DITETAPKAN, $period->status);
        $this->assertNotNull($period->locked_at);

        $realizationDraft = KpiRealization::factory()->create();
        $this->assertSame(RealizationStatus::DRAFT, $realizationDraft->status);

        $realizationSubmitted = KpiRealization::factory()->submitted()->create();
        $this->assertSame(RealizationStatus::DIAJUKAN, $realizationSubmitted->status);
        $this->assertNotNull($realizationSubmitted->submitted_at);

        $realizationVerified = KpiRealization::factory()->verified()->create();
        $this->assertSame(RealizationStatus::TERVERIFIKASI, $realizationVerified->status);
        $this->assertNotNull($realizationVerified->verified_at);

        $realizationRejected = KpiRealization::factory()->rejected()->create();
        $this->assertSame(RealizationStatus::DITOLAK, $realizationRejected->status);
        $this->assertNotNull($realizationRejected->reject_reason);
    }
}
