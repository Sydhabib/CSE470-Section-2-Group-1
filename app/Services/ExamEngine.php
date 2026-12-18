<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Features 21-26, ported from Nazifa's exam_engine.py (same rules and weights).
class ExamEngine
{
    // F22: with difficulty quotas take N of each difficulty, otherwise take total_questions from the pool
    public static function selectQuestions(Collection $questions, array $rules, bool $shuffle = true): array
    {
        $quotas = array_filter($rules['difficulty_quotas'] ?? [], fn ($n) => (int) $n > 0);
        $selected = [];
        if ($quotas) {
            foreach ($quotas as $diff => $count) {
                $pool = $questions->where('difficulty', $diff)->values()->all();
                if ($shuffle) {
                    shuffle($pool);
                }
                $selected = array_merge($selected, array_slice($pool, 0, (int) $count));
            }
        } else {
            $pool = $questions->values()->all();
            if ($shuffle) {
                shuffle($pool);
            }
            $selected = array_slice($pool, 0, (int) ($rules['total_questions'] ?? count($pool)));
        }
        if ($shuffle) {
            shuffle($selected);
        }
        return array_map(fn ($q) => $q->id, $selected);
    }

    // F23 + F24: first call makes a session, later calls resume it (reconnect_count + 1)
    public static function startOrResume(Exam $exam, User $user): array
    {
        return DB::transaction(function () use ($exam, $user) {
            $attempt = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', $user->id)
                ->where('status', 'in_progress')
                ->lockForUpdate()
                ->first();
            $resumed = (bool) $attempt;
            if ($attempt) {
                $attempt->increment('reconnect_count');
                $attempt->events()->create(['type' => 'resume', 'meta' => 'reconnect #' . $attempt->reconnect_count]);
            } else {
                $ids = $exam->question_ids;
                if ($exam->shuffle_questions) {
                    shuffle($ids);
                }
                $attempt = ExamAttempt::create([
                    'exam_id' => $exam->id, 'student_id' => $user->id, 'question_order' => $ids,
                    'answers' => [], 'started_at' => now(), 'last_saved_at' => now(),
                ]);
            }
            return [$attempt, $resumed];
        });
    }

    public static function remainingSeconds(ExamAttempt $attempt): int
    {
        $elapsed = max(0, (int) $attempt->started_at->diffInSeconds(now()));
        return max(0, $attempt->exam->duration_minutes * 60 - $elapsed);
    }

    // questions as the student sees them, without answer keys; option order is stable per attempt
    public static function render(ExamAttempt $attempt): array
    {
        $map = Question::whereIn('id', $attempt->question_order)->get()->keyBy('id');
        $out = [];
        foreach ($attempt->question_order as $qid) {
            $q = $map->get($qid);
            if (!$q) {
                continue;
            }
            $opts = $q->options ?? [];
            if ($attempt->exam->shuffle_options && $opts) {
                mt_srand($attempt->id * 1000 + $q->id);
                shuffle($opts);
                mt_srand();
            }
            $out[] = ['id' => $q->id, 'topic' => $q->topic, 'learning_outcome' => $q->learning_outcome, 'difficulty' => $q->difficulty,
                'question_type' => $q->question_type, 'prompt' => $q->prompt, 'options' => $opts, 'max_points' => $q->max_points];
        }
        return $out;
    }

    // F23: merge new answers into the saved ones
    public static function autosave(ExamAttempt $attempt, array $answers): int
    {
        $count = DB::transaction(function () use ($attempt, $answers) {
            $locked = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'in_progress') {
                return count($locked->answers ?? []);
            }
            $allowed = array_flip(array_map('strval', $locked->question_order ?? []));
            $current = $locked->answers ?? [];
            foreach ($answers as $qid => $value) {
                $key = (string) $qid;
                if (isset($allowed[$key])) {
                    $current[$key] = $value;
                }
            }
            $locked->update(['answers' => $current, 'last_saved_at' => now()]);
            return count($current);
        });
        $attempt->refresh();
        return $count;
    }

    // F25: MCQ exact match; multi-select ratio = max(0, (correct - 0.5*wrong) / number of correct answers)
    public static function gradeObjective(Question $q, $answer): array
    {
        $key = $q->answerKey();
        $max = (float) $q->max_points;
        if ($q->question_type === 'mcq') {
            if (is_scalar($answer) && strtolower(trim((string) $answer)) === strtolower(trim((string) $key))) {
                return [$max, 'Exact MCQ match'];
            }
            return [0.0, "Incorrect MCQ (expected '{$key}')"];
        }
        if ($q->question_type === 'multi_select') {
            $expected = array_unique(array_map(fn ($x) => strtolower(trim((string) $x)), (array) $key));
            $given = is_array($answer)
                ? array_unique(array_map(fn ($x) => strtolower(trim((string) $x)), array_filter($answer, 'is_scalar')))
                : [];
            if (!$expected) {
                return [0.0, 'No answer key configured'];
            }
            $tp = count(array_intersect($expected, $given));
            $fp = count(array_diff($given, $expected));
            $ratio = max(0.0, ($tp - 0.5 * $fp) / count($expected));
            return [round($ratio * $max, 2), "Partial credit: {$tp}/" . count($expected) . " correct, {$fp} wrong"];
        }
        return [0.0, 'Non-objective question'];
    }

    public static function tokenize(?string $text): array
    {
        preg_match_all('/[a-z0-9_]+/', strtolower((string) $text), $m);
        return $m[0];
    }

    public static function cosine(array $a, array $b): float
    {
        if (!$a || !$b) {
            return 0.0;
        }
        $ca = array_count_values($a);
        $cb = array_count_values($b);
        $dot = 0;
        foreach (array_intersect_key($ca, $cb) as $t => $v) {
            $dot += $v * $cb[$t];
        }
        $ma = sqrt(array_sum(array_map(fn ($v) => $v * $v, $ca)));
        $mb = sqrt(array_sum(array_map(fn ($v) => $v * $v, $cb)));
        return ($ma && $mb) ? $dot / ($ma * $mb) : 0.0;
    }

    // F26: score = (0.50*keyword coverage + 0.35*cosine similarity to the model answer + 0.15*depth) * max points
    public static function evaluateSubjective(Question $q, $answer): array
    {
        $max = (float) $q->max_points;
        $text = is_scalar($answer) ? trim((string) $answer) : '';
        if ($text === '') {
            return [0.0, ['feedback' => 'No response submitted.', 'keyword_coverage' => 0.0, 'semantic_similarity' => 0.0]];
        }
        $keywords = array_values(array_unique(array_filter(
            array_map(fn ($k) => strtolower(trim((string) $k)), $q->rubric_keywords ?? []),
            fn ($k) => $k !== ''
        )));
        $tokens = self::tokenize($text);
        $set = array_flip($tokens);
        $lower = strtolower($text);
        $matched = array_values(array_filter($keywords, fn ($k) => str_contains($lower, $k) || isset($set[$k])));
        $kwRatio = $keywords ? count($matched) / count($keywords) : 0.7;
        $refKey = $q->answerKey();
        $ref = is_scalar($refKey) ? self::tokenize((string) $refKey) : [];
        $sim = $ref ? self::cosine($tokens, $ref) : $kwRatio;
        $minWords = $q->question_type === 'essay' ? 12 : 5;
        $depth = min(1.0, count($tokens) / max(1, $minWords));
        $weighted = 0.50 * $kwRatio + 0.35 * $sim + 0.15 * $depth;
        $score = round(min($max, max(0.0, $weighted * $max)), 2);
        $missing = array_values(array_diff($keywords, $matched));
        $feedback = 'Matched ' . count($matched) . '/' . count($keywords) . ' rubric concepts; semantic alignment ' . round($sim * 100, 1) . '%.'
            . ($missing ? ' Missing concepts: ' . implode(', ', array_slice($missing, 0, 5)) . '.' : ' All key concepts covered.');
        return [$score, ['feedback' => $feedback, 'matched_keywords' => $matched, 'missing_keywords' => $missing,
            'keyword_coverage' => round($kwRatio * 100, 1), 'semantic_similarity' => round($sim * 100, 1)]];
    }

    // submit: F25 for objective questions, F26 for written ones
    public static function submit(ExamAttempt $attempt): ExamAttempt
    {
        DB::transaction(function () use ($attempt) {
            $locked = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'in_progress') {
                return;
            }
            $order = $locked->question_order ?? [];
            $map = Question::whereIn('id', $order)->get()->keyBy('id');
            $answers = $locked->answers ?? [];
            $obj = $subj = $max = 0.0;
            $breakdown = [];
            foreach ($order as $qid) {
                $q = $map->get($qid);
                if (!$q) {
                    continue;
                }
                $max += $q->max_points;
                $ans = $answers[(string) $qid] ?? null;
                if ($q->isObjective()) {
                    [$earned, $fb] = self::gradeObjective($q, $ans);
                    $obj += $earned;
                    $meta = ['feedback' => $fb];
                } else {
                    [$earned, $meta] = self::evaluateSubjective($q, $ans);
                    $subj += $earned;
                }
                $breakdown[(string) $qid] = ['question_id' => $q->id, 'question_type' => $q->question_type, 'topic' => $q->topic,
                    'learning_outcome' => $q->learning_outcome, 'difficulty' => $q->difficulty,
                    'earned' => $earned, 'max_points' => $q->max_points] + $meta;
            }
            $locked->update([
                'objective_score' => round($obj, 2), 'subjective_score' => round($subj, 2), 'max_score' => round($max, 2),
                'final_score' => round($obj + $subj + (float) $locked->override_delta, 2), 'breakdown' => $breakdown,
                'submitted_at' => now(), 'status' => 'graded',
            ]);
        });
        return $attempt->refresh();
    }

    // F27 + F31: change one question's earned points and keep final score in step
    public static function adjustQuestion(ExamAttempt $attempt, int $questionId, float $newPoints): float
    {
        $change = DB::transaction(function () use ($attempt, $questionId, $newPoints) {
            $locked = ExamAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $b = $locked->breakdown ?? [];
            $key = (string) $questionId;
            if (!isset($b[$key])) {
                throw new \InvalidArgumentException('Question not in this attempt.');
            }
            $newPoints = round(max(0.0, min((float) $b[$key]['max_points'], $newPoints)), 2);
            $delta = round($newPoints - (float) $b[$key]['earned'], 2);
            $b[$key]['earned'] = $newPoints;
            $b[$key]['adjusted'] = true;
            $locked->breakdown = $b;
            $locked->final_score = round((float) $locked->final_score + $delta, 2);
            $locked->save();
            return $delta;
        });
        $attempt->refresh();
        return $change;
    }
}