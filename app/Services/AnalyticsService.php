<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\User;

// F30: percentage per learning outcome, topic and difficulty from graded breakdowns.
// Anything under 60% becomes a weakness with a study suggestion.
class AnalyticsService
{
    public static function forStudent(User $student, ?string $course = null): array
    {
        $attempts = ExamAttempt::with('exam')->where('student_id', $student->id)->where('status', 'graded')
            ->when($course, fn ($q) => $q->whereHas('exam', fn ($e) => $e->where('course_code', $course)))->get();
        return self::aggregate($attempts);
    }

    public static function aggregate($attempts): array
    {
        $groups = ['learning_outcome' => [], 'topic' => [], 'difficulty' => []];
        foreach ($attempts as $a) {
            foreach ($a->breakdown ?? [] as $row) {
                foreach (array_keys($groups) as $g) {
                    $k = $row[$g] ?? 'n/a';
                    $groups[$g][$k]['earned'] = ($groups[$g][$k]['earned'] ?? 0) + $row['earned'];
                    $groups[$g][$k]['max'] = ($groups[$g][$k]['max'] ?? 0) + $row['max_points'];
                }
            }
        }
        $result = [];
        $weak = [];
        foreach ($groups as $g => $items) {
            foreach ($items as $k => $v) {
                $pct = $v['max'] ? round($v['earned'] / $v['max'] * 100, 1) : 0;
                $result[$g][$k] = $pct;
                if ($g !== 'difficulty' && $pct < 60) {
                    $weak[] = ['group' => $g, 'name' => $k, 'pct' => $pct,
                        'tip' => $pct < 40 ? "Re-study {$k} from the start and practise easy questions first." : "Revise {$k} and try medium questions."];
                }
            }
        }
        usort($weak, fn ($a, $b) => $a['pct'] <=> $b['pct']);
        $overall = $attempts->sum('max_score') ? round($attempts->sum('final_score') / $attempts->sum('max_score') * 100, 1) : 0;
        return ['groups' => $result, 'weak' => $weak, 'overall' => $overall, 'attempts' => $attempts];
    }
}
