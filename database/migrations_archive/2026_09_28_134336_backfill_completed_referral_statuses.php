<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('point_transactions')
            ->where('type', 'referral')
            ->where('description', 'like', 'Bonus referral:%')
            ->select(['id', 'user_id', 'description', 'created_at'])
            ->orderBy('id')
            ->chunkById(500, function ($transactions): void {
                $referralEntries = [];

                foreach ($transactions as $transaction) {
                    if (preg_match('/\(([^()]*)\)/', $transaction->description, $matches) !== 1) {
                        continue;
                    }

                    $referralEntries[] = [
                        'referrer_id' => (int) $transaction->user_id,
                        'member_id' => $matches[1],
                        'created_at' => $transaction->created_at,
                    ];
                }

                if ($referralEntries === []) {
                    return;
                }

                $referrals = DB::table('users')
                    ->whereIn('member_id', array_column($referralEntries, 'member_id'))
                    ->whereIn('referred_by_id', array_column($referralEntries, 'referrer_id'))
                    ->get(['id', 'member_id', 'referred_by_id', 'referral_reward_awarded_at'])
                    ->keyBy(fn (object $user): string => $user->referred_by_id.'|'.$user->member_id);

                foreach ($referralEntries as $entry) {
                    $referral = $referrals->get($entry['referrer_id'].'|'.$entry['member_id']);

                    if (! $referral) {
                        continue;
                    }

                    DB::table('users')
                        ->where('id', $referral->id)
                        ->update([
                            'referral_status' => 'completed',
                            'referral_reward_awarded_at' => $referral->referral_reward_awarded_at ?? $entry['created_at'],
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Existing referral rewards are the source of truth and cannot be safely reverted.
    }
};
