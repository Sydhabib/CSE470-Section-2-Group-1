<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\Question;

// F29: compares every pair of written/code answers to the same question.
// Text: Jaccard of word 3-gram shingles + cosine of word counts.
// Code: comments and whitespace removed and names replaced by "id" first, so renaming variables does not hide copying.
class SimilarityService
{
    private const KEYWORDS = ['if', 'else', 'for', 'while', 'return', 'def', 'class', 'int', 'float', 'public', 'private', 'static', 'void', 'new', 'in', 'and', 'or', 'not', 'import', 'from', 'function', 'var', 'let', 'const', 'print', 'range', 'len', 'true', 'false', 'null', 'none'];

    public static function normalizeCode(string $code): string
    {
        $code = preg_replace('~/\*.*?\*/~s', ' ', $code);
        $code = preg_replace('~(//|#).*$~m', ' ', $code);
        $tokens = preg_split('/([^A-Za-z0-9_])/', strtolower($code), -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $out = [];
        foreach ($tokens as $t) {
            if (trim($t) === '') {
                continue;
            }
            if (preg_match('/^[a-z_][a-z0-9_]*$/', $t) && !in_array($t, self::KEYWORDS, true)) {
                $t = 'id';
            }
            $out[] = $t;
        }
        return implode(' ', $out);
    }

    public static function shingles(array $tokens, int $k = 3): array
    {
        if (count($tokens) < $k) {
            return $tokens ? [implode(' ', $tokens)] : [];
        }
        $s = [];
        for ($i = 0; $i <= count($tokens) - $k; $i++) {
            $s[implode(' ', array_slice($tokens, $i, $k))] = true;
        }
        return array_keys($s);
    }

    public static function jaccard(array $a, array $b): float
    {
        if (!$a || !$b) {
            return 0.0;
        }
        $inter = count(array_intersect($a, $b));
        $union = count(array_unique(array_merge($a, $b)));
        return $union ? $inter / $union : 0.0;
    }

    public static function compare(string $a, string $b, bool $isCode): array
    {
        if ($isCode) {
            $ta = explode(' ', self::normalizeCode($a));
            $tb = explode(' ', self::normalizeCode($b));
        } else {
            $ta = ExamEngine::tokenize($a);
            $tb = ExamEngine::tokenize($b);
        }
        $j = self::jaccard(self::shingles($ta), self::shingles($tb));
        $c = ExamEngine::cosine($ta, $tb);
        return ['jaccard' => round($j, 3), 'cosine' => round($c, 3), 'score' => round(0.6 * $j + 0.4 * $c, 3)];
    }

    public static function scanExam(Exam $exam, float $threshold = 0.6): array
    {
        $attempts = $exam->attempts()->with('student')->where('status', 'graded')->get();
        $questions = Question::whereIn('id', $exam->question_ids)->whereNotIn('question_type', ['mcq', 'multi_select'])->get();
        $pairs = [];
        foreach ($questions as $q) {
            $list = $attempts->filter(fn ($a) => trim((string) (($a->answers ?? [])[(string) $q->id] ?? '')) !== '')->values();
            for ($i = 0; $i < $list->count(); $i++) {
                for ($j = $i + 1; $j < $list->count(); $j++) {
                    $a = $list[$i];
                    $b = $list[$j];
                    $r = self::compare($a->answers[(string) $q->id], $b->answers[(string) $q->id], $q->question_type === 'code');
                    if ($r['score'] >= $threshold) {
                        $pairs[] = $r + ['question' => $q, 'a' => $a, 'b' => $b];
                    }
                }
            }
        }
        usort($pairs, fn ($x, $y) => $y['score'] <=> $x['score']);
        return $pairs;
    }
}
