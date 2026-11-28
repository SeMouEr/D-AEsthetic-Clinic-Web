<?php

namespace Tests\Feature;

use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BackfillCompletedReferralStatusesTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_referral_reward_marks_only_matching_friend_as_completed(): void
    {
        $referrer = User::create([
            'name' => 'Referrer Member',
            'email' => 'referrer@example.com',
            'phone' => '081200000001',
            'role' => 'customer',
            'status' => 'active',
            'member_id' => 'DAE-M-100001',
            'password' => Hash::make('password'),
        ]);

        $rewardedFriend = User::create([
            'name' => 'Rewarded Friend',
            'email' => 'rewarded@example.com',
            'phone' => '081200000002',
            'role' => 'customer',
            'status' => 'active',
            'member_id' => 'DAE-M-100002',
            'referred_by_id' => $referrer->id,
            'referral_status' => 'pending',
            'password' => Hash::make('password'),
        ]);

        $waitingFriend = User::create([
            'name' => 'Waiting Friend',
            'email' => 'waiting@example.com',
            'phone' => '081200000003',
            'role' => 'customer',
            'status' => 'active',
            'member_id' => 'DAE-M-100003',
            'referred_by_id' => $referrer->id,
            'referral_status' => 'pending',
            'password' => Hash::make('password'),
        ]);

        PointTransaction::create([
            'user_id' => $referrer->id,
            'amount' => 200,
            'direction' => 'credit',
            'type' => 'referral',
            'description' => 'Bonus referral: Rewarded Friend (DAE-M-100002) telah menyelesaikan treatment pertamanya (APT-202609-0001)',
            'created_by' => 'System Auto',
            'created_at' => '2026-09-27 15:00:00',
        ]);

        $migrationPath = file_exists(database_path('migrations/2026_09_28_134336_backfill_completed_referral_statuses.php'))
            ? database_path('migrations/2026_09_28_134336_backfill_completed_referral_statuses.php')
            : database_path('migrations_archive/2026_09_28_134336_backfill_completed_referral_statuses.php');
        $migration = require $migrationPath;
        $migration->up();

        $this->assertSame('completed', $rewardedFriend->fresh()->referral_status);
        $this->assertSame(
            '2026-09-27 15:00:00',
            $rewardedFriend->fresh()->referral_reward_awarded_at->format('Y-m-d H:i:s')
        );
        $this->assertSame('pending', $waitingFriend->fresh()->referral_status);

        $response = $this->actingAs($referrer)->get(route('customer.membership'));

        $response->assertSee('Berhasil (Reward Cair)');
        $response->assertSee('Menunggu Treatment Pertama');
    }
}
