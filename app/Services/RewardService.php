<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class RewardService
{
    public function award(User $user, string $source, int $points): bool
    {
        return DB::transaction(function () use ($user, $source, $points): bool {
            $learner = User::query()->lockForUpdate()->findOrFail($user->id);
            if (DB::table('reward_events')->where('user_id', $user->id)->where('source', $source)->exists()) {
                return false;
            }
            DB::table('reward_events')->insert(['user_id' => $user->id, 'source' => $source, 'points' => $points, 'created_at' => now(), 'updated_at' => now()]);
            $learner->increment('points', $points);
            foreach (DB::table('badges')->where('points_required', '<=', $learner->points)->get() as $badge) {
                DB::table('user_badge')->insertOrIgnore(['user_id' => $user->id, 'badge_id' => $badge->id, 'awarded_at' => now()]);
            }

            return true;
        });
    }
}
