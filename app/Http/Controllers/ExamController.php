<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Services\AuditLogger;
use App\Services\ExamEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// F21 question bank, F22 builder, F23 timed exam + auto-save, F24 resume, F25/F26 grading on submit, F28 signals
class ExamController extends Controller
{
    // ---------- F21 ----------
    public function questions(Request $request): View
    {
        $q = Question::query()
            ->when($request->filled('course_code'), fn ($w) => $w->where('course_code', strtoupper(preg_replace('/\s+/', '', (string) $request->input('course_code')))))
            ->when($request->filled('difficulty'), fn ($w) => $w->where('difficulty', $request->input('difficulty')))
            ->when($request->filled('learning_outcome'), fn ($w) => $w->where('learning_outcome', $request->input('learning_outcome')))
            ->when($request->filled('topic'), fn ($w) => $w->where('topic', 'like', '%' . $request->input('topic') . '%'));
        $questions = $q->orderBy('course_code')->orderBy('learning_outcome')->get();
        $summary = Question::selectRaw('course_code, difficulty, count(*) c')->groupBy('course_code', 'difficulty')->get()->groupBy('course_code');
        return view('exams.questions', compact('questions', 'summary'));
    }

    public function storeQuestion(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'course_code' => ['required', 'string', 'max:20'], 'topic' => ['required', 'string', 'max:120'],
            'learning_outcome' => ['required', 'string', 'max:20'], 'difficulty' => ['required', 'in:easy,medium,hard'],
            'question_type' => ['required', 'in:mcq,multi_select,short_answer,essay,code'], 'prompt' => ['required', 'string'],
            'options' => ['nullable', 'string'], 'correct_answer' => ['nullable', 'string'], 'rubric_keywords' => ['nullable', 'string'],
            'max_points' => ['required', 'numeric', 'min:0.5', 'max:100'],
        ]);
        $options = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) ($v['options'] ?? '')))));
        $answer = trim((string) ($v['correct_answer'] ?? ''));
        if ($v['question_type'] === 'multi_select') {
            $answer = array_values(array_filter(array_map('trim', explode(',', $answer))));
        }
        if (in_array($v['question_type'], ['mcq', 'multi_select'], true)) {
            if (count($options) < 2) {
                return back()->withInput()->withErrors(['options' => 'Objective questions need at least 2 options (one per line).']);
            }
            foreach ((array) $answer as $a) {
                if (!in_array($a, $options, true)) {
                    return back()->withInput()->withErrors(['correct_answer' => "Answer '{$a}' is not one of the options."]);
                }
            }
        }
        $q = Question::create([
            'creator_id' => $request->user()->id, 'course_code' => strtoupper(preg_replace('/\s+/', '', $v['course_code'])), 'topic' => $v['topic'],
            'learning_outcome' => strtoupper($v['learning_outcome']), 'difficulty' => $v['difficulty'], 'question_type' => $v['question_type'],
            'prompt' => $v['prompt'], 'options' => $options, 'correct_answer' => ['value' => $answer],
            'rubric_keywords' => array_values(array_filter(array_map(fn ($k) => strtolower(trim($k)), explode(',', (string) ($v['rubric_keywords'] ?? ''))))),
            'max_points' => $v['max_points'],
        ]);
        AuditLogger::record('exam.question_added', $q);
        return back()->with('success', 'Question added to the bank.');
    }

    public function destroyQuestion(Question $question): RedirectResponse
    {
        $question->delete();
        return back()->with('success', 'Question removed.');
    }

    // ---------- F22 ----------
    public function index(Request $request): View
    {
        $user = $request->user();
        $exams = Exam::withCount('attempts')->where('is_published', true)->latest()->get();
        $mine = ExamAttempt::where('student_id', $user->id)->get()->keyBy('exam_id');
        $courses = Question::select('course_code')->distinct()->pluck('course_code');
        $pool = Question::selectRaw('course_code, difficulty, count(*) c')->groupBy('course_code', 'difficulty')->get()->groupBy('course_code');
        return view('exams.index', compact('exams', 'mine', 'courses', 'pool'));
    }

    public function build(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:180'], 'course_code' => ['required', 'string', 'max:20'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'easy' => ['nullable', 'integer', 'min:0'], 'medium' => ['nullable', 'integer', 'min:0'], 'hard' => ['nullable', 'integer', 'min:0'],
            'total_questions' => ['nullable', 'integer', 'min:1'], 'learning_outcomes' => ['nullable', 'string'],
        ]);
        $quotas = array_filter(['easy' => (int) ($v['easy'] ?? 0), 'medium' => (int) ($v['medium'] ?? 0), 'hard' => (int) ($v['hard'] ?? 0)]);
        $rules = ['difficulty_quotas' => $quotas, 'total_questions' => $v['total_questions'] ?? null];
        $courseCode = strtoupper(preg_replace('/\s+/', '', (string) $v['course_code']));
        $pool = Question::where('course_code', $courseCode);
        if (!empty($v['learning_outcomes'])) {
            $los = array_map(fn ($x) => strtoupper(trim($x)), explode(',', $v['learning_outcomes']));
            $pool->whereIn('learning_outcome', $los);
            $rules['learning_outcomes'] = $los;
        }
        $pool = $pool->get();
        foreach ($quotas as $diff => $n) {
            $have = $pool->where('difficulty', $diff)->count();
            if ($have < $n) {
                return back()->withInput()->withErrors(['easy' => "Rule asks for {$n} {$diff} questions but the bank has only {$have}."]);
            }
        }
        $ids = ExamEngine::selectQuestions($pool, $rules, $request->boolean('shuffle_questions', true));
        if (!$ids) {
            return back()->withInput()->withErrors(['course_code' => 'No questions matched these rules.']);
        }
        $exam = Exam::create(['creator_id' => $request->user()->id, 'title' => $v['title'], 'course_code' => $courseCode,
            'duration_minutes' => $v['duration_minutes'], 'rules' => $rules, 'question_ids' => $ids,
            'shuffle_questions' => $request->boolean('shuffle_questions'), 'shuffle_options' => $request->boolean('shuffle_options')]);
        AuditLogger::record('exam.built', $exam, ['questions' => count($ids)]);
        return back()->with('success', "Exam '{$exam->title}' built with " . count($ids) . ' questions.');
    }

    // ---------- F23 + F24 ----------
    public function take(Request $request, Exam $exam): View|RedirectResponse
    {
        $done = ExamAttempt::where('exam_id', $exam->id)->where('student_id', $request->user()->id)->where('status', 'graded')->first();
        if ($done) {
            return redirect()->route('exams.result', $done);
        }
        [$attempt, $resumed] = ExamEngine::startOrResume($exam, $request->user());
        $remaining = ExamEngine::remainingSeconds($attempt);
        if ($remaining <= 0) {
            ExamEngine::submit($attempt);
            return redirect()->route('exams.result', $attempt)->with('success', 'Time was up, your saved answers were submitted.');
        }
        $questions = ExamEngine::render($attempt);
        return view('exams.take', compact('exam', 'attempt', 'resumed', 'remaining', 'questions'));
    }

    public function autosave(Request $request, ExamAttempt $attempt): JsonResponse
    {
        abort_unless($attempt->student_id === $request->user()->id, 404);
        if ($attempt->status !== 'in_progress') {
            return response()->json(['message' => 'Session already submitted'], 400);
        }
        if (ExamEngine::remainingSeconds($attempt) <= 0) {
            ExamEngine::submit($attempt);
            return response()->json(['message' => 'Time is up', 'submitted' => true], 409);
        }
        $count = ExamEngine::autosave($attempt, (array) $request->input('answers', []));
        return response()->json(['saved_count' => $count, 'last_saved_at' => $attempt->last_saved_at->format('H:i:s'), 'remaining' => ExamEngine::remainingSeconds($attempt)]);
    }

    // F28: the page reports tab hides, window blur, copy and paste
    public function signal(Request $request, ExamAttempt $attempt): JsonResponse
    {
        abort_unless($attempt->student_id === $request->user()->id, 404);
        $v = $request->validate(['type' => ['required', 'in:tab_hidden,window_blur,copy,paste,fullscreen_exit'], 'meta' => ['nullable', 'string', 'max:200']]);
        if ($attempt->status === 'in_progress') {
            $attempt->events()->create($v);
            if ($v['type'] === 'tab_hidden') {
                $attempt->increment('tab_switches');
            }
        }
        return response()->json(['tab_switches' => $attempt->tab_switches]);
    }

    public function submit(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        abort_unless($attempt->student_id === $request->user()->id, 404);
        if ($attempt->status === 'in_progress') {
            $expired = ExamEngine::remainingSeconds($attempt) <= 0;
            if (!$expired) {
                ExamEngine::autosave($attempt, (array) $request->input('answers', []));
            }
            ExamEngine::submit($attempt);
            AuditLogger::record('exam.submitted', $attempt, [
                'score' => $attempt->final_score,
                'expired' => $expired,
            ]);
            if ($expired) {
                return redirect()->route('exams.result', $attempt)->with('success', 'Time was up, your saved answers were submitted.');
            }
        }
        return redirect()->route('exams.result', $attempt)->with('success', 'Submitted and graded.');
    }

    public function result(Request $request, ExamAttempt $attempt): View
    {
        $u = $request->user();
        abort_unless($attempt->student_id === $u->id || $u->hasPermission('exams.grade'), 403);
        $attempt->load(['exam', 'student', 'regrades']);
        $questions = Question::whereIn('id', $attempt->question_order)->get()->keyBy('id');
        return view('exams.result', compact('attempt', 'questions'));
    }
    // F22: dedicated Rule-Based Exam Builder page
    public function builder(): View
    {
        $exams = Exam::withCount('attempts')->latest()->get();
        $courses = Question::select('course_code')->distinct()->orderBy('course_code')->pluck('course_code');
        $pool = Question::selectRaw('course_code, difficulty, count(*) c')
            ->groupBy('course_code', 'difficulty')
            ->get()
            ->groupBy('course_code');
        $totalQuestions = Question::count();
        $totalAttempts = ExamAttempt::count();

        return view('exams.builder', compact('exams', 'courses', 'pool', 'totalQuestions', 'totalAttempts'));
    }

    // F24: dedicated Session Resume & Connectivity Recovery page
    public function resume(Request $request): View
    {
        $user = $request->user();
        $canGrade = $user->hasPermission('exams.grade');

        $baseQuery = ExamAttempt::with(['exam', 'student']);
        if (!$canGrade) {
            $baseQuery->where('student_id', $user->id);
        }

        $active = (clone $baseQuery)
            ->where('status', 'in_progress')
            ->orderByDesc('last_saved_at')
            ->get()
            ->map(function (ExamAttempt $a) {
                $rem = $a->exam ? ExamEngine::remainingSeconds($a) : 0;
                return [
                    'attempt' => $a,
                    'remaining_sec' => $rem,
                    'remaining_label' => $rem > 0 ? intdiv($rem, 60) . ':' . sprintf('%02d', $rem % 60) : 'Expired',
                    'saved_count' => count($a->answers ?? []),
                    'total_count' => count($a->question_order ?? []),
                ];
            });

        $history = (clone $baseQuery)
            ->where('reconnect_count', '>', 0)
            ->orderByDesc('updated_at')
            ->get();

        $totalReconnects = (int) (clone $baseQuery)->sum('reconnect_count');
        $totalSavedAnswers = $active->sum('saved_count');

        return view('exams.resume', compact('active', 'history', 'canGrade', 'totalReconnects', 'totalSavedAnswers'));
    }

    // F25: dedicated Objective Auto-Grading & Partial Credit Evaluator breakdown
    public function objectiveGrading(Request $request): View
    {
        $user = $request->user();
        $canGrade = $user->hasPermission('exams.grade');
        $exams = Exam::latest()->get();
        $exam = $request->filled('exam') ? $exams->firstWhere('id', (int) $request->input('exam')) : null;

        $attempts = ExamAttempt::with(['exam', 'student'])
            ->where('status', 'graded')
            ->when(!$canGrade, fn ($q) => $q->where('student_id', $user->id))
            ->when($exam, fn ($q) => $q->where('exam_id', $exam->id))
            ->orderByDesc('submitted_at')
            ->get();

        $rows = [];
        $fullCreditCount = 0;
        $earnedSum = 0.0;
        $maxSum = 0.0;

        foreach ($attempts as $a) {
            foreach (($a->breakdown ?? []) as $item) {
                if (!in_array($item['question_type'] ?? '', ['mcq', 'multi_select'], true)) {
                    continue;
                }
                $earned = (float) ($item['earned'] ?? 0);
                $max = (float) ($item['max_points'] ?? 0);
                $earnedSum += $earned;
                $maxSum += $max;
                if ($max > 0 && $earned >= $max) {
                    $fullCreditCount++;
                }
                $rows[] = [
                    'attempt' => $a,
                    'item' => $item,
                ];
            }
        }

        $attemptCount = $attempts->count();
        $avgScorePct = $maxSum > 0 ? round($earnedSum / $maxSum * 100, 1) : 0.0;

        return view('exams.objective', compact('exams', 'exam', 'rows', 'canGrade', 'attemptCount', 'avgScorePct', 'fullCreditCount'));
    }

    // F26: dedicated Deterministic Short-Answer, Essay & Code Grader breakdown
    public function subjectiveGrading(Request $request): View
    {
        $user = $request->user();
        $canGrade = $user->hasPermission('exams.grade');
        $exams = Exam::latest()->get();
        $exam = $request->filled('exam') ? $exams->firstWhere('id', (int) $request->input('exam')) : null;

        $attempts = ExamAttempt::with(['exam', 'student'])
            ->where('status', 'graded')
            ->when(!$canGrade, fn ($q) => $q->where('student_id', $user->id))
            ->when($exam, fn ($q) => $q->where('exam_id', $exam->id))
            ->orderByDesc('submitted_at')
            ->get();

        $rows = [];
        $kwSum = 0.0;
        $simSum = 0.0;

        foreach ($attempts as $a) {
            foreach (($a->breakdown ?? []) as $item) {
                if (!in_array($item['question_type'] ?? '', ['short_answer', 'essay', 'code'], true)) {
                    continue;
                }
                $kwSum += (float) ($item['keyword_coverage'] ?? 0);
                $simSum += (float) ($item['semantic_similarity'] ?? 0);
                $rows[] = [
                    'attempt' => $a,
                    'item' => $item,
                ];
            }
        }

        $attemptCount = $attempts->count();
        $count = count($rows);
        $avgKw = $count > 0 ? round($kwSum / $count, 1) : 0.0;
        $avgSim = $count > 0 ? round($simSum / $count, 1) : 0.0;
        $emptyRubricCount = Question::whereNotIn('question_type', ['mcq', 'multi_select'])
            ->get()
            ->filter(fn ($q) => empty($q->rubric_keywords))
            ->count();

        return view('exams.subjective', compact('exams', 'exam', 'rows', 'canGrade', 'attemptCount', 'avgKw', 'avgSim', 'emptyRubricCount'));
    }
}
