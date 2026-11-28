<?php

namespace Database\Seeders\Kpi;

use App\Enums\Kpi\Direction;
use App\Enums\Kpi\Qualification;
use App\Enums\Kpi\RealizationStatus;
use App\Enums\Kpi\SourceCode;
use App\Models\Kpi\KpiEmployeeProfile;
use App\Models\Kpi\KpiIndicator;
use App\Models\Kpi\KpiPeriod;
use App\Models\Kpi\KpiRealization;
use App\Models\Kpi\KpiRevenueEntry;
use App\Models\Kpi\KpiRewardPosition;
use App\Models\Kpi\KpiUnit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KpiDemoSeeder extends Seeder
{
    /**
     * Run the demo/test seeder for local development.
     * Creates demo employees and sample realizations.
     */
    public function run(): void
    {
        // 1. Ensure master KPI data exists
        $this->call(KpiSeeder::class);

        $period = KpiPeriod::where('year', 2027)->firstOrFail();
        $units = KpiUnit::all()->keyBy('code');

        // 2. Ensure owner exists
        $owner = User::firstOrCreate(
            ['email' => 'owner@example.com'],
            [
                'name' => 'dr. Ummi Hani',
                'role' => User::ROLE_OWNER,
                'status' => 'active',
                'password' => Hash::make('password'),
                'phone' => '082322999336',
                'must_change_password' => false,
            ]
        );

        // 3. Demo Employees (nama berbasis peran/bidang agar rapi & aman untuk presentasi)
        $staffDefs = [
            [
                'name' => 'Dokter Pelaksana Klinik (U1)',
                'email' => 'dokter.u1@clinic.com',
                'unit_code' => 'U1',
                'position' => 'Koordinator Dokter Pelaksana',
                'qualification' => null,
                'is_head' => true,
                'reward_code' => 'DOKTER',
            ],
            [
                'name' => 'Beautician 1 (Perawat)',
                'email' => 'beautician.perawat@clinic.com',
                'unit_code' => 'U2',
                'position' => 'Kepala Beautician & Terapis',
                'qualification' => Qualification::PERAWAT,
                'is_head' => true,
                'reward_code' => 'BEAUTICIAN_PB',
            ],
            [
                'name' => 'Beautician 2 (Bidan)',
                'email' => 'beautician.bidan@clinic.com',
                'unit_code' => 'U2',
                'position' => 'Beautician & Terapis Medis',
                'qualification' => Qualification::BIDAN,
                'is_head' => false,
                'reward_code' => 'BEAUTICIAN_PB',
            ],
            [
                'name' => 'Beautician 3 (Non-medis)',
                'email' => 'beautician.nonmedis@clinic.com',
                'unit_code' => 'U2',
                'position' => 'Beautician Facial & Estetika',
                'qualification' => Qualification::NON_MEDIS,
                'is_head' => false,
                'reward_code' => 'BEAUTICIAN_NM',
            ],
            [
                'name' => 'Admin Front Office & Kasir',
                'email' => 'fo.u3@clinic.com',
                'unit_code' => 'U3',
                'position' => 'Kepala Front Office & Kasir',
                'qualification' => null,
                'is_head' => true,
                'reward_code' => 'FRONT_OFFICE',
            ],
            [
                'name' => 'Marketing & CS Online',
                'email' => 'marketing.u4@clinic.com',
                'unit_code' => 'U4',
                'position' => 'Koordinator Marketing & CS Online',
                'qualification' => null,
                'is_head' => true,
                'reward_code' => 'MARKETING',
            ],
            [
                'name' => 'Staf Farmasi & Gudang',
                'email' => 'farmasi.u5@clinic.com',
                'unit_code' => 'U5',
                'position' => 'Kepala Farmasi & Gudang',
                'qualification' => null,
                'is_head' => true,
                'reward_code' => 'FARMASI',
            ],
            [
                'name' => 'Staf Keuangan, SDM & Umum',
                'email' => 'keuangan.u6@clinic.com',
                'unit_code' => 'U6',
                'position' => 'Kepala Keuangan, SDM & Umum',
                'qualification' => null,
                'is_head' => true,
                'reward_code' => 'KEUANGAN',
            ],
        ];

        $users = [];
        foreach ($staffDefs as $def) {
            $user = User::updateOrCreate(
                ['email' => $def['email']],
                [
                    'name' => $def['name'],
                    'role' => User::ROLE_KARYAWAN,
                    'status' => 'active',
                    'password' => Hash::make('password'),
                    'must_change_password' => false,
                ]
            );

            $unit = $units[$def['unit_code']];
            $rewardPos = KpiRewardPosition::where('period_id', $period->id)
                ->where('code', $def['reward_code'])
                ->first();

            KpiEmployeeProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'unit_id' => $unit->id,
                    'position' => $def['position'],
                    'qualification' => $def['qualification'],
                    'is_unit_head' => $def['is_head'],
                    'reward_position_id' => $rewardPos?->id,
                    'is_active' => true,
                ]
            );

            $users[$def['email']] = $user;
        }

        // 4. Sample Revenue Entries (TW I: Jan, Feb, Mar)
        $revenueSamples = [
            ['month' => 1, 'unit_code' => 'U1', 'source' => SourceCode::DOKTER, 'amount' => 28000000, 'input' => $users['dokter.u1@clinic.com']],
            ['month' => 2, 'unit_code' => 'U1', 'source' => SourceCode::DOKTER, 'amount' => 27500000, 'input' => $users['dokter.u1@clinic.com']],
            ['month' => 3, 'unit_code' => 'U1', 'source' => SourceCode::DOKTER, 'amount' => 29000000, 'input' => $users['dokter.u1@clinic.com']],

            ['month' => 1, 'unit_code' => 'U2', 'source' => SourceCode::BEAUTICIAN, 'amount' => 26000000, 'input' => $users['beautician.perawat@clinic.com']],
            ['month' => 2, 'unit_code' => 'U2', 'source' => SourceCode::BEAUTICIAN, 'amount' => 28000000, 'input' => $users['beautician.perawat@clinic.com']],
            ['month' => 3, 'unit_code' => 'U2', 'source' => SourceCode::BEAUTICIAN, 'amount' => 30000000, 'input' => $users['beautician.perawat@clinic.com']],

            ['month' => 1, 'unit_code' => 'U2', 'source' => SourceCode::INFUS, 'amount' => 11000000, 'input' => $users['beautician.perawat@clinic.com']],
            ['month' => 2, 'unit_code' => 'U2', 'source' => SourceCode::INFUS, 'amount' => 12000000, 'input' => $users['beautician.perawat@clinic.com']],
            ['month' => 3, 'unit_code' => 'U2', 'source' => SourceCode::INFUS, 'amount' => 11500000, 'input' => $users['beautician.perawat@clinic.com']],

            ['month' => 1, 'unit_code' => 'U3', 'source' => SourceCode::FRONT_OFFICE, 'amount' => 16000000, 'input' => $users['fo.u3@clinic.com']],
            ['month' => 2, 'unit_code' => 'U3', 'source' => SourceCode::FRONT_OFFICE, 'amount' => 17000000, 'input' => $users['fo.u3@clinic.com']],
            ['month' => 3, 'unit_code' => 'U3', 'source' => SourceCode::FRONT_OFFICE, 'amount' => 17500000, 'input' => $users['fo.u3@clinic.com']],

            ['month' => 1, 'unit_code' => 'U4', 'source' => SourceCode::ONLINE, 'amount' => 26000000, 'input' => $users['marketing.u4@clinic.com']],
            ['month' => 2, 'unit_code' => 'U4', 'source' => SourceCode::ONLINE, 'amount' => 28000000, 'input' => $users['marketing.u4@clinic.com']],
            ['month' => 3, 'unit_code' => 'U4', 'source' => SourceCode::ONLINE, 'amount' => 28500000, 'input' => $users['marketing.u4@clinic.com']],
        ];

        foreach ($revenueSamples as $rev) {
            KpiRevenueEntry::updateOrCreate(
                [
                    'period_id' => $period->id,
                    'month' => $rev['month'],
                    'source_code' => $rev['source']->value,
                ],
                [
                    'unit_id' => $units[$rev['unit_code']]->id,
                    'amount_idr' => $rev['amount'],
                    'input_by' => $rev['input']->id,
                    'notes' => "Realisasi {$rev['source']->label()} Bulan {$rev['month']}",
                ]
            );
        }

        // 5. Sample Realizations for TW 1
        $u1Indicators = KpiIndicator::where('period_id', $period->id)
            ->where('unit_id', $units['U1']->id)
            ->get();

        foreach ($u1Indicators as $ind) {
            $target = $ind->targets()->where('quarter', 1)->first();
            $targetVal = $target?->value ?? 100.0;
            $realVal = $ind->direction === Direction::HIGHER ? $targetVal * 1.02 : $targetVal * 0.95;

            KpiRealization::updateOrCreate(
                [
                    'indicator_id' => $ind->id,
                    'employee_user_id' => null,
                    'quarter' => 1,
                ],
                [
                    'value' => round($realVal, 4),
                    'status' => RealizationStatus::TERVERIFIKASI,
                    'input_by' => $users['dokter.u1@clinic.com']->id,
                    'submitted_at' => now()->subDays(5),
                    'verified_by' => $owner->id,
                    'verified_at' => now()->subDay(),
                    'notes' => 'Realisasi TW I terverifikasi dokter',
                ]
            );
        }
    }
}
