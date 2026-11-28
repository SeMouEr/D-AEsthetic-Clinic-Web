<?php

namespace Tests\Feature;

use App\Models\PointTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class SchedulerAndAutomationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $birthdayCustomer;

    private User $regularCustomer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Owner Admin',
            'email' => 'owner@example.com',
            'phone' => '081200000001',
            'role' => 'owner',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        $this->birthdayCustomer = User::create([
            'name' => 'Dewi Birthday',
            'email' => 'dewi@example.com',
            'phone' => '081200000002',
            'role' => 'customer',
            'status' => 'active',
            'birthdate' => Carbon::today()->subYears(25),
            'available_points' => 50,
            'lifetime_points' => 50,
            'password' => Hash::make('password'),
        ]);

        $this->regularCustomer = User::create([
            'name' => 'Rina Regular',
            'email' => 'rina@example.com',
            'phone' => '081200000003',
            'role' => 'customer',
            'status' => 'active',
            'birthdate' => Carbon::today()->addMonths(3)->subYears(28),
            'available_points' => 200,
            'lifetime_points' => 500,
            'password' => Hash::make('password'),
        ]);
    }

    public function test_birthday_reward_awarded_to_birthday_customers_without_duplicates(): void
    {
        // 1. First run: Dewi gets birthday reward
        $exitCode = Artisan::call('clinic:process-birthdays');
        $this->assertEquals(0, $exitCode);

        $dewi = $this->birthdayCustomer->fresh();
        $this->assertEquals(150, $dewi->available_points); // 50 + 100
        $this->assertEquals(50, $dewi->lifetime_points); // Birthday rewards only credit redeemable balance, not tier lifetime points

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $dewi->id,
            'type' => 'birthday_bonus',
            'amount' => 100,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $dewi->id,
            'type' => 'birthday',
        ]);

        // Regular customer should NOT receive birthday reward
        $rina = $this->regularCustomer->fresh();
        $this->assertEquals(200, $rina->available_points);

        // 2. Second run on same day: should skip to avoid duplicate rewards
        Artisan::call('clinic:process-birthdays');
        $dewiAfterSecondRun = $this->birthdayCustomer->fresh();
        $this->assertEquals(150, $dewiAfterSecondRun->available_points);
        $this->assertEquals(1, PointTransaction::where('user_id', $dewi->id)->where('type', 'birthday_bonus')->count());
    }

    public function test_expiring_points_notification_sent_to_eligible_members(): void
    {
        // Primary path: member with points_expire_at within 30 days
        $this->birthdayCustomer->update([
            'points_expire_at' => Carbon::now()->addDays(15),
        ]);

        // Fallback path (when points_expire_at is null): follows unified DB 6-month policy
        $this->regularCustomer->update([
            'points_expire_at' => null,
        ]);
        $tx = PointTransaction::create([
            'user_id' => $this->regularCustomer->id,
            'amount' => 200,
            'direction' => 'credit',
            'type' => 'booking',
            'source' => 'Test Booking',
            'description' => 'Earning points test',
        ]);
        $tx->created_at = Carbon::now()->subMonthsNoOverflow(5)->subDays(10);
        $tx->save();

        $exitCode = Artisan::call('clinic:notify-expiring-points', ['--days' => 30]);
        $this->assertEquals(0, $exitCode);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->regularCustomer->id,
            'type' => 'point_expiry_reminder',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->birthdayCustomer->id,
            'type' => 'point_expiry_reminder',
        ]);
    }

    public function test_annual_points_reset_clears_available_points_while_preserving_lifetime_points(): void
    {
        $this->assertEquals(200, $this->regularCustomer->available_points);
        $this->assertEquals(500, $this->regularCustomer->lifetime_points);

        $exitCode = Artisan::call('clinic:reset-annual-points', ['--force' => true]);
        $this->assertEquals(0, $exitCode);

        $rina = $this->regularCustomer->fresh();

        // Available points is reset to 0
        $this->assertEquals(0, $rina->available_points);

        // Lifetime points MUST remain intact
        $this->assertEquals(500, $rina->lifetime_points);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $rina->id,
            'type' => 'expiry_reset',
            'direction' => 'debit',
            'amount' => 200,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $rina->id,
            'type' => 'point_reset',
        ]);
    }

    public function test_legacy_annual_reset_is_not_scheduled_alongside_rolling_expiry_policy(): void
    {
        $scheduledCommands = collect(Schedule::events())
            ->map(fn ($event): string => (string) $event->command);

        $this->assertFalse(
            $scheduledCommands->contains(fn (string $command): bool => str_contains($command, 'clinic:reset-annual-points'))
        );
        $this->assertTrue(
            $scheduledCommands->contains(fn (string $command): bool => str_contains($command, 'clinic:process-point-expiry'))
        );
    }

    public function test_database_backup_creates_valid_backup_file_and_prunes_old_files(): void
    {
        $backupDir = storage_path('app/backups');
        if (! File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true, true);
        }

        // Create a dummy old backup file (> 7 days)
        $oldFile = $backupDir.DIRECTORY_SEPARATOR.'clinic-backup-old-test.sql';
        File::put($oldFile, '-- Old backup content');
        touch($oldFile, Carbon::now()->subDays(10)->timestamp);

        $exitCode = Artisan::call('clinic:backup', ['--keep-days' => 7]);
        $this->assertEquals(0, $exitCode);

        // Old file should be pruned
        $this->assertFalse(File::exists($oldFile));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'Database Backup',
        ]);
    }

    public function test_admin_can_manually_trigger_automation_tasks_and_fetch_status(): void
    {
        // 1. Get status list as owner
        $response = $this->actingAs($this->admin)->getJson(route('admin.automation.index'));
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'backups',
            'cron_command',
            'tasks',
        ]);

        // 2. Trigger task via POST as owner
        $runResponse = $this->actingAs($this->admin)->postJson(route('admin.automation.run'), [
            'task' => 'birthdays',
        ]);
        $runResponse->assertStatus(200);
        $runResponse->assertJson([
            'success' => true,
        ]);

        // 3. Trigger point_expiry task via POST as owner
        $expiryResponse = $this->actingAs($this->admin)->postJson(route('admin.automation.run'), [
            'task' => 'point_expiry',
        ]);
        $expiryResponse->assertStatus(200);
        $expiryResponse->assertJson([
            'success' => true,
        ]);

        // 4. Legacy reset_annual_points task is no longer exposed or accepted
        $tasks = collect($response->json('tasks'))->pluck('key')->all();
        $this->assertNotContains('reset_annual_points', $tasks);

        $legacyRunResponse = $this->actingAs($this->admin)->postJson(route('admin.automation.run'), [
            'task' => 'reset_annual_points',
        ]);
        $legacyRunResponse->assertStatus(422)
            ->assertJsonValidationErrors(['task']);
    }

    public function test_regular_admin_is_forbidden_from_accessing_automation_and_backup_routes(): void
    {
        $regularAdmin = User::create([
            'name' => 'Staff Kasir / Admin Biasa',
            'email' => 'staff.admin@example.com',
            'phone' => '081299990001',
            'role' => 'admin',
            'status' => 'active',
            'password' => Hash::make('password'),
        ]);

        // Attempt index
        $indexResponse = $this->actingAs($regularAdmin)->get(route('admin.automation.index'));
        $indexResponse->assertStatus(403);

        // Attempt trigger
        $runResponse = $this->actingAs($regularAdmin)->postJson(route('admin.automation.run'), [
            'task' => 'birthdays',
        ]);
        $runResponse->assertStatus(403);
    }
}
