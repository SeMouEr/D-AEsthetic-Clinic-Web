import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

export default async function globalSetup() {
    const rootDir = process.cwd();
    const tempSqlite = path.join(rootDir, 'database', 'e2e.sqlite');
    if (fs.existsSync(tempSqlite)) {
        fs.unlinkSync(tempSqlite);
    }

    // Prepare Sesi 00 test accounts non-destructively using existing seeded accounts
    const phpCode = `
        require 'vendor/autoload.php';
        $app = require_once 'bootstrap/app.php';
        $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();

        $pwd = Illuminate\\Support\\Facades\\Hash::make('password');

        // 1. Owner (owner@example.com) & Admin (admin@example.com)
        App\\Models\\User::where('email', 'owner@example.com')->update([
            'status' => 'active',
            'must_change_password' => false,
            'password' => $pwd,
        ]);
        App\\Models\\User::where('email', 'admin@example.com')->update([
            'status' => 'active',
            'must_change_password' => false,
            'password' => $pwd,
        ]);

        // 2. Pasien A (customertest@example.com, id=12)
        App\\Models\\User::where('email', 'customertest@example.com')->update([
            'name' => 'Pasien Uji A',
            'phone' => '081277778881',
            'role' => 'customer',
            'status' => 'active',
            'must_change_password' => false,
            'password' => $pwd,
        ]);
        $pasienA = App\\Models\\User::where('email', 'customertest@example.com')->first();

        // 3. Inactive User (testpatient@daesthetic.com, id=23 for Sesi 02.7 login rejection test)
        App\\Models\\User::where('email', 'testpatient@daesthetic.com')->update([
            'role' => 'customer',
            'status' => 'inactive',
            'must_change_password' => false,
            'password' => $pwd,
        ]);

        // 4. Must Change Password User (test@gmail.com, id=24 for Sesi 02.10-02.11 MustChangePasswordMiddleware test)
        App\\Models\\User::where('email', 'test@gmail.com')->update([
            'role' => 'customer',
            'status' => 'active',
            'must_change_password' => true,
            'password' => $pwd,
        ]);

        // 5. Karyawan KPI User (budi@example.com, id=13 for Sesi 15 & Sesi 18.4 RBAC test)
        App\\Models\\User::where('email', 'budi@example.com')->update([
            'role' => 'karyawan',
            'status' => 'active',
            'must_change_password' => false,
            'password' => $pwd,
        ]);
        $karyawan = App\\Models\\User::where('email', 'budi@example.com')->first();

        $kpiUnit = App\\Models\\Kpi\\KpiUnit::first();
        $kpiProfile = null;
        if ($kpiUnit && $karyawan) {
            $kpiProfile = App\\Models\\Kpi\\KpiEmployeeProfile::updateOrCreate(
                ['user_id' => $karyawan->id],
                [
                    'unit_id' => $kpiUnit->id,
                    'position' => 'Front Office Staff',
                    'is_unit_head' => true,
                    'is_active' => true,
                ]
            );
        }

        // 6. Existing booking belonging to another customer (user_id != Pasien A) for IDOR & Admin detail test
        $otherAppt = App\\Models\\Booking::whereNotNull('user_id')
            ->where('user_id', '!=', $pasienA?->id ?? 12)
            ->first() ?? App\\Models\\Booking::first();

        $state = [
            'pasienAId' => $pasienA?->id ?? 12,
            'pasienBBookingId' => $otherAppt?->id ?? 1,
            'pasienBBookingCode' => $otherAppt?->booking_code ?? 'TRX-20260927-0001',
            'inactiveEmail' => 'testpatient@daesthetic.com',
            'mustChangeEmail' => 'test@gmail.com',
            'karyawanEmail' => 'budi@example.com',
            'karyawanId' => $karyawan?->id ?? 13,
            'kpiUnitId' => $kpiUnit?->id,
            'kpiProfileId' => $kpiProfile?->id,
        ];

        file_put_contents('tests/e2e/.e2e-state.json', json_encode($state, JSON_PRETTY_PRINT));
    `;

    execFileSync('php', ['-r', phpCode], { cwd: rootDir, stdio: 'inherit' });
}
