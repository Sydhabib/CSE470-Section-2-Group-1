<?php

namespace App\Services;

use App\Models\AssetLoan;
use App\Models\Rental;
use App\Models\RentalDispute;
use App\Models\SafetyReport;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// F4: trust score 0-100 rebuilt from what the user actually did.
class TrustScoreService
{
    public static function breakdown(User $user): array
    {
        $rows = [['Base score', 50]];
        if ($user->is_verified) {
            $rows[] = ['Verified institutional email', 10];
        }
        if ($user->id_status === 'approved') {
            $rows[] = ['Digital ID approved', 10];
        }
        if ($user->exists && $user->id !== null) {
            $uid = (int) $user->id;
            $done = Rental::where('status', 'closed')
                ->whereDoesntHave('disputes')
                ->where(fn ($q) => $q->where('borrower_id', $uid)
                    ->orWhereHas('resource', fn ($rq) => $rq->where('owner_id', $uid)))
                ->count();
            if ($done > 0) {
                $rows[] = ["{$done} clean rental(s) completed", min(15, $done * 3)];
            }
            $tutor = TutorProfile::where('user_id', $uid)->first();
            if ($tutor && (int) $tutor->rating_count > 0 && $tutor->avg_rating !== null) {
                $avgRating = max(0.0, min(5.0, (float) $tutor->avg_rating));
                $avgDisplay = round($avgRating, 2);
                $rows[] = ["Tutor rating {$avgDisplay}/5", round(($avgRating - 3.0) * 4.0, 1)];
            }
            $lost = RentalDispute::where('status', 'resolved')
                ->where('awarded_to_owner', '>', 0)
                ->whereHas('rental', fn ($q) => $q->where('borrower_id', $uid))
                ->count();
            if ($lost > 0) {
                $rows[] = ["{$lost} damage dispute(s) lost", -8 * $lost];
            }
            $late = AssetLoan::where('borrower_id', $uid)
                ->where('late_fee', '>', 0)
                ->count();
            if ($late > 0) {
                $rows[] = ["{$late} late equipment return(s)", -4 * $late];
            }
            $upheld = SafetyReport::where('reported_user_id', $uid)
                ->where('status', 'upheld')
                ->count();
            if ($upheld > 0) {
                $rows[] = ["{$upheld} misconduct report(s) upheld", -12 * $upheld];
            }
        }
        $violations = max(0, (int) $user->violation_count);
        if ($violations > 0) {
            $rows[] = ["{$violations} suspension(s) on record", -10 * $violations];
        }

        $raw = round((float) array_sum(array_column($rows, 1)), 1);
        $score = max(0.0, min(100.0, $raw));
        if (floor($score) == $score) {
            $score = (int) $score;
        }
        return ['rows' => $rows, 'score' => $score];
    }

    public static function recompute(User $user, string $event = 'recalculated'): float
    {
        if (!$user->exists || $user->id === null) {
            return (float) self::breakdown($user)['score'];
        }
        $trimmed = trim($event);
        $cleanEvent = mb_substr($trimmed !== '' ? $trimmed : 'recalculated', 0, 100);

        return DB::transaction(function () use ($user, $cleanEvent) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $old = round((float) $locked->trust_score, 2);
            $new = round((float) self::breakdown($locked)['score'], 2);
            $delta = round($new - $old, 2);
            if (abs($delta) >= 0.01) {
                $locked->trust_score = $new;
                $locked->saveQuietly();
                $locked->trustEvents()->create([
                    'event' => $cleanEvent,
                    'delta' => $delta,
                    'note' => "{$old} -> {$new}",
                ]);
                if ((int) $user->id === (int) $locked->id) {
                    $user->setAttribute('trust_score', $locked->getAttribute('trust_score'));
                    $user->syncOriginalAttribute('trust_score');
                }
            }
            return $new;
        });
    }

    // F8 uses this: trusted users put down a smaller deposit
    public static function depositMultiplier(float $score): float
    {
        if (!is_finite($score)) {
            return 1.25;
        }
        $clamped = max(0.0, min(100.0, $score));
        return match (true) {
            $clamped >= 80.0 => 0.5,
            $clamped >= 60.0 => 0.75,
            $clamped >= 40.0 => 1.0,
            default => 1.25,
        };
    }
}