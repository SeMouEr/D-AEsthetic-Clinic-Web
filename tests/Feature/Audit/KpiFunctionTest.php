<?php

namespace Tests\Feature\Audit;

use App\Enums\Kpi\RealizationStatus;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use Database\Seeders\Kpi\KpiDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KpiFunctionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $karyawanFO;

    private User $karyawanBeautician;

    private KpiPeriod $period;

    private KpiUnit $unitFO;

    private KpiUnit $unitBeautician;

    private KpiUnit $unitMedis;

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
        $this->karyawanBeautician = User::where('email', 'beautician.perawat@clinic.com')->firstOrFail();

        $this->period = KpiPeriod::where('year', 2027)->firstOrFail();
        $this->unitFO = KpiUnit::where('code', 'U3')->firstOrFail();
        $this->unitMedis = KpiUnit::where('code', 'U1')->firstOrFail();
        $this->unitBeautician = KpiUnit::where('code', 'U2')->firstOrFail();
    }

    /**
     * 1. Admin dilarang mengakses modul KPI sama sekali (HTTP 403).
     */
    public function test_admin_is_forbidden_from_all_kpi_routes(): void
    {
        $response = $this->actingAs($this->admin)->get(route('kpi.dashboard'));
        $response->assertStatus(403);

        $responseSheet = $this->actingAs($this->admin)->get(route('kpi.sheet'));
        $responseSheet->assertStatus(403);

        $responseKelola = $this->actingAs($this->admin)->get(route('kpi.kelola.verifikasi'));
        $responseKelola->assertStatus(403);
    }

    /**
     * 2. Karyawan dilarang mengakses halaman kelola dan laporan cetak khusus owner (HTTP 403).
     */
    public function test_karyawan_cannot_access_owner_only_kpi_routes(): void
    {
        // Akses menu Kelola
        $response = $this->actingAs($this->karyawanFO)->get(route('kpi.kelola.verifikasi'));
        $response->assertStatus(403);

        $responseMonitoring = $this->actingAs($this->karyawanFO)->get(route('kpi.kelola.monitoring'));
        $responseMonitoring->assertStatus(403);

        $responseRekap = $this->actingAs($this->karyawanFO)->get(route('kpi.kelola.rekap'));
        $responseRekap->assertStatus(403);

        $responseKaryawan = $this->actingAs($this->karyawanFO)->get(route('kpi.kelola.karyawan'));
        $responseKaryawan->assertStatus(403);

        // Akses Cetak Khusus Owner
        $responsePrintClinic = $this->actingAs($this->karyawanFO)->get(route('kpi.print.clinic'));
        $responsePrintClinic->assertStatus(403);

        $responsePrintRewardTim = $this->actingAs($this->karyawanFO)->get(route('kpi.print.reward-summary'));
        $responsePrintRewardTim->assertStatus(403);
    }

    /**
     * 3. Proteksi IDOR: Karyawan tidak dapat mencetak lembar atau slip reward karyawan/unit lain (HTTP 403).
     */
    public function test_karyawan_cannot_access_other_employee_sheets_or_slips_idor(): void
    {
        // Karyawan FO (U3) mencoba mencetak slip reward personal Karyawan Beautician (U2)
        $responseSlip = $this->actingAs($this->karyawanFO)->get(route('kpi.print.personal-reward', [
            'employee' => $this->karyawanBeautician->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));
        $responseSlip->assertStatus(403);

        // Karyawan FO (U3) mencoba mencetak lembar unit Medis (U1)
        $responseUnit = $this->actingAs($this->karyawanFO)->get(route('kpi.print.unit', [
            'unit' => $this->unitMedis->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));
        $responseUnit->assertStatus(403);

        // Karyawan FO (U3) mencoba mencetak lembar individu Beautician
        $responseInd = $this->actingAs($this->karyawanFO)->get(route('kpi.print.individual', [
            'employee' => $this->karyawanBeautician->id,
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));
        $responseInd->assertStatus(403);
    }

    /**
     * 4. Alur input realisasi: Karyawan dapat menyimpan draf dan mengajukan verifikasi.
     */
    public function test_karyawan_can_save_draft_and_submit_realizations(): void
    {
        // Pilih indikator #2 FO (input manual, bukan #1 yg auto-synced dari Pendapatan Bulanan)
        $indicator = KpiIndicator::where('unit_id', $this->unitFO->id)
            ->where('period_id', $this->period->id)
            ->where('number', 2)
            ->firstOrFail();

        // 1. Simpan Draf
        $draftResponse = $this->actingAs($this->karyawanFO)->post(route('kpi.sheet.draft'), [
            'period_id' => $this->period->id,
            'quarter' => 1,
            'realizations' => [
                $indicator->id => 85.5,
            ],
            'notes' => [
                $indicator->id => 'Draf pengisian realisasi triwulan 1',
            ],
        ]);
        $draftResponse->assertRedirect();
        $draftResponse->assertSessionHas('success');

        $realization = KpiRealization::where('indicator_id', $indicator->id)
            ->where('quarter', 1)
            ->first();
        $this->assertNotNull($realization);
        $this->assertEquals(RealizationStatus::DRAFT, $realization->status);
        $this->assertEquals(85.5, (float) $realization->value);

        // 2. Submit Pengajuan ke Owner
        $submitResponse = $this->actingAs($this->karyawanFO)->post(route('kpi.sheet.submit'), [
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]);
        $submitResponse->assertRedirect();
        $submitResponse->assertSessionHas('success');

        $this->assertEquals(RealizationStatus::DIAJUKAN, $realization->fresh()->status);
    }

    /**
     * 5. Modal verifikasi Owner: Penolakan wajib menyertakan alasan penolakan (reject_reason).
     */
    public function test_owner_verification_reject_requires_reason(): void
    {
        // Pilih indikator #2 FO (input manual, bukan #1 yg auto-synced dari Pendapatan Bulanan)
        $indicator = KpiIndicator::where('unit_id', $this->unitFO->id)
            ->where('period_id', $this->period->id)
            ->where('number', 2)
            ->firstOrFail();

        $realization = KpiRealization::updateOrCreate([
            'indicator_id' => $indicator->id,
            'quarter' => 1,
        ], [
            'value' => 90,
            'status' => RealizationStatus::DIAJUKAN,
            'input_by' => $this->karyawanFO->id,
        ]);

        // Coba tolak tanpa alasan -> Gagal Validasi
        $invalidResponse = $this->actingAs($this->owner)->post(route('kpi.kelola.verifikasi.reject', $realization->id), [
            'reject_reason' => '',
        ]);
        $invalidResponse->assertSessionHasErrors('reject_reason');

        // Tolak dengan alasan valid -> Sukses
        $validResponse = $this->actingAs($this->owner)->post(route('kpi.kelola.verifikasi.reject', $realization->id), [
            'reject_reason' => 'Bukti pendukung laporan belum dilampirkan.',
        ]);
        $validResponse->assertRedirect();
        $validResponse->assertSessionHas('success');

        $this->assertEquals(RealizationStatus::DITOLAK, $realization->fresh()->status);
        $this->assertEquals('Bukti pendukung laporan belum dilampirkan.', $realization->fresh()->reject_reason);
    }

    /**
     * 6. Modal verifikasi Owner: Koreksi realisasi mewajibkan nilai dan catatan koreksi.
     */
    public function test_owner_verification_correct_requires_value_and_notes(): void
    {
        // Pilih indikator #2 FO (input manual, bukan #1 yg auto-synced dari Pendapatan Bulanan)
        $indicator = KpiIndicator::where('unit_id', $this->unitFO->id)
            ->where('period_id', $this->period->id)
            ->where('number', 2)
            ->firstOrFail();

        $realization = KpiRealization::updateOrCreate([
            'indicator_id' => $indicator->id,
            'quarter' => 1,
        ], [
            'value' => 70,
            'status' => RealizationStatus::DIAJUKAN,
            'input_by' => $this->karyawanFO->id,
        ]);

        // Gagal jika nilai/catatan kosong
        $invalidResponse = $this->actingAs($this->owner)->post(route('kpi.kelola.verifikasi.correct', $realization->id), [
            'value' => '',
            'notes' => '',
        ]);
        $invalidResponse->assertSessionHasErrors(['value', 'notes']);

        // Sukses jika nilai & catatan valid
        $validResponse = $this->actingAs($this->owner)->post(route('kpi.kelola.verifikasi.correct', $realization->id), [
            'value' => 75.0,
            'notes' => 'Penyesuaian setelah recheck data fisik buku tamu.',
        ]);
        $validResponse->assertRedirect();
        $validResponse->assertSessionHas('success');

        $fresh = $realization->fresh();
        $this->assertEquals(RealizationStatus::TERVERIFIKASI, $fresh->status);
        $this->assertEquals(75.0, (float) $fresh->value);
        $this->assertEquals('Penyesuaian setelah recheck data fisik buku tamu.', $fresh->notes);
    }

    /**
     * 7. Owner dapat mereset sandi karyawan dan mengaktifkan flag must_change_password.
     */
    public function test_owner_can_reset_employee_password(): void
    {
        $response = $this->actingAs($this->owner)->post(route('kpi.kelola.karyawan.reset-password', $this->karyawanFO->id));
        $response->assertRedirect();
        $response->assertSessionHas('temp_password');

        $this->assertTrue($this->karyawanFO->fresh()->must_change_password);

        // Karyawan sekarang dicegat saat mengakses dashboard dan diarahkan ke halaman ganti password
        $blockedResponse = $this->actingAs($this->karyawanFO->fresh())->get(route('kpi.dashboard'));
        $blockedResponse->assertRedirect(route('kpi.password'));
    }

    /**
     * 8. Karyawan dapat mengunduh lembar miliknya sendiri via shortcut lembar-saya (kpi.print.my-sheet).
     */
    public function test_karyawan_can_download_their_own_sheet_pdf(): void
    {
        $response = $this->actingAs($this->karyawanFO)->get(route('kpi.print.my-sheet', [
            'period_id' => $this->period->id,
            'quarter' => 1,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
    }

    /**
     * 9. Owner dapat mengakses seluruh halaman master pengelolaan KPI.
     */
    public function test_owner_can_access_all_kpi_management_pages(): void
    {
        $routes = [
            'kpi.dashboard',
            'kpi.revenue',
            'kpi.reward',
            'kpi.kelola.verifikasi',
            'kpi.kelola.monitoring',
            'kpi.kelola.rekap',
            'kpi.kelola.reward',
            'kpi.kelola.periode',
            'kpi.kelola.unit',
            'kpi.kelola.indikator',
            'kpi.kelola.distribusi',
            'kpi.kelola.setting',
            'kpi.kelola.karyawan',
        ];

        foreach ($routes as $route) {
            $response = $this->actingAs($this->owner)->get(route($route));
            $response->assertStatus(200, "Gagal mengakses rute: {$route}");
        }
    }
}
