<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\RegradeRequest;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\AuditLogger;
use App\Services\ExamEngine;
use App\Services\SimilarityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// F27 override, F28 integrity report, F29 similarity, F30 analytics, F31 regrade workflow
class GradingController extends Controller
{
    public function index(Request $request): View
    {
        $exams = Exam::latest()->get();
        $exam = $exams->firstWhere('id', (int) $request->input('exam')) ?? $exams->first();
        $attempts = $exam ? $exam->attempts()->with('student')->withCount('events')->orderByDesc('final_score')->get() : collect();
        return view('grading.index', compact('exams', 'exam', 'attempts'));
    }

    // F27: whole-attempt adjustment with a reason, or a single question's points
    public function override(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        $v = $request->validate(['question_id' => ['nullable', 'integer'], 'points' => ['nullable', 'numeric'], 'delta' => ['nullable', 'numeric', 'between:-100,100'], 'reason' => ['required', 'string', 'min:5', 'max:255']]);
        if ($attempt->status !== 'graded') {
            return back()->withErrors(['reason' => 'Only graded attempts can be adjusted.']);
        }
        if (!empty($v['question_id']) && isset($v['points'])) {
            $change = ExamEngine::adjustQuestion($attempt, (int) $v['question_id'], (float) $v['points']);
        } else {
            $change = (float) ($v['delta'] ?? 0);
            $attempt->override_delta += $change;
            $attempt->final_score = round($attempt->final_score + $change, 2);
        }
        $attempt->override_reason = $v['reason'];
        $attempt->overridden_by = $request->user()->id;
        $attempt->save();
        AuditLogger::record('exam.score_override', $attempt, ['change' => $change, 'reason' => $v['reason']]);
        return back()->with('success', 'Score adjusted by ' . ($change >= 0 ? '+' : '') . $change . '. New total ' . $attempt->final_score . '.');
    }

    // F28
    public function integrity(ExamAttempt $attempt): View
    {
        $attempt->load(['exam', 'student', 'events']);
        $counts = $attempt->events->groupBy('type')->map->count();
        // risk: each tab hide 3, blur 1, paste 2, copy 1, fullscreen exit 2
        $risk = ($counts['tab_hidden'] ?? 0) * 3 + ($counts['window_blur'] ?? 0) + ($counts['paste'] ?? 0) * 2 + ($counts['copy'] ?? 0) + ($counts['fullscreen_exit'] ?? 0) * 2;
        $level = $risk >= 12 ? 'High' : ($risk >= 5 ? 'Medium' : 'Low');
        return view('grading.integrity', compact('attempt', 'counts', 'risk', 'level'));
    }

    // F29
    public function similarity(Request $request): View
    {
        $exams = Exam::latest()->get();
        $exam = $exams->firstWhere('id', (int) $request->input('exam')) ?? $exams->first();
        $threshold = (float) $request->input('threshold', 0.6);
        $pairs = $exam ? SimilarityService::scanExam($exam, $threshold) : [];
        return view('grading.similarity', compact('exams', 'exam', 'pairs', 'threshold'));
    }

    // F30: student sees own report; faculty can pick a student and see the class view
    public function analytics(Request $request): View
    {
        $u = $request->user();
        $student = $u;
        $class = null;
        $students = collect();
        if ($u->hasPermission('exams.grade')) {
            $class = AnalyticsService::aggregate(ExamAttempt::where('status', 'graded')->get());
            $students = User::whereIn('id', ExamAttempt::select('student_id'))->orderBy('name')->get();
            if ($request->filled('student')) {
                $student = User::findOrFail($request->input('student'));
            } elseif ($students->isNotEmpty() && !$students->contains('id', $u->id)) {
                $student = $students->first();
            }
        }
        $report = AnalyticsService::forStudent($student, $request->input('course'));
        return view('grading.analytics', compact('student', 'report', 'class', 'students'));
    }
    // ---------- F31 ----------
    public function regrades(Request $request): View
    {
        $u = $request->user();
        $q = RegradeRequest::with(['attempt.exam', 'student'])->latest();
        if (!$u->hasPermission('exams.grade')) {
            $q->where('student_id', $u->id);
        }
        return view('grading.regrades', ['requests' => $q->get()]);
    }

    public function requestRegrade(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        abort_unless($attempt->student_id === $request->user()->id, 403);
        $v = $request->validate(['question_id' => ['nullable', 'integer'], 'reason' => ['required', 'string', 'min:15', 'max:1000']]);
        if ($attempt->status !== 'graded') {
            return back()->withErrors(['reason' => 'You can ask for a regrade only after grading.']);
        }
        if ($attempt->submitted_at->lt(now()->subDays(7))) {
            return back()->withErrors(['reason' => 'The 7-day regrade window has closed.']);
        }
        if ($attempt->regrades()->where('status', 'pending')->exists()) {
            return back()->withErrors(['reason' => 'You already have a pending request for this exam.']);
        }
        $r = $attempt->regrades()->create(['student_id' => $request->user()->id, 'question_id' => ($v['question_id'] ?? null) ?: null, 'reason' => $v['reason']]);
        AuditLogger::record('exam.regrade_requested', $r);
        return back()->with('success', 'Regrade request sent to the instructor.');
    }

    public function decideRegrade(Request $request, RegradeRequest $regrade): RedirectResponse
    {
        $v = $request->validate(['decision' => ['required', 'in:accepted,rejected'], 'new_points' => ['nullable', 'numeric', 'min:0'], 'response' => ['required', 'string', 'max:255']]);
        if ($regrade->status !== 'pending') {
            return back()->withErrors(['decision' => 'Already decided.']);
        }
        $change = 0;
        if ($v['decision'] === 'accepted' && $regrade->question_id && isset($v['new_points'])) {
            $change = ExamEngine::adjustQuestion($regrade->attempt, $regrade->question_id, (float) $v['new_points']);
        }
        $regrade->update(['status' => $v['decision'], 'response' => $v['response'], 'score_change' => $change, 'reviewed_by' => $request->user()->id]);
        AuditLogger::record('exam.regrade_' . $v['decision'], $regrade, ['change' => $change]);
        return back()->with('success', 'Regrade ' . $v['decision'] . ($change ? " (score change {$change})" : '') . '.');
    }
    // F28: campus-wide Tab-Switch & Anti-Cheating Signal dashboard
    public function integrityOverview(Request $request): View
    {
        $exams = Exam::latest()->get();
        $exam = $request->filled('exam') ? $exams->firstWhere('id', (int) $request->input('exam')) : null;

        $attempts = ExamAttempt::with(['exam', 'student', 'events'])
            ->when($exam, fn ($q) => $q->where('exam_id', $exam->id))
            ->get();

        $rows = [];
        $highCount = 0;
        $mediumCount = 0;
        $totalTabSwitches = 0;

        foreach ($attempts as $a) {
            $counts = $a->events->groupBy('type')->map->count();
            $tab = (int) ($counts['tab_hidden'] ?? 0);
            $blur = (int) ($counts['window_blur'] ?? 0);
            $copy = (int) ($counts['copy'] ?? 0);
            $paste = (int) ($counts['paste'] ?? 0);
            $fs = (int) ($counts['fullscreen_exit'] ?? 0);

            // Same weights as GradingController::integrity()
            $risk = $tab * 3 + $blur + $paste * 2 + $copy + $fs * 2;
            $level = $risk >= 12 ? 'High' : ($risk >= 5 ? 'Medium' : 'Low');

            if ($level === 'High') {
                $highCount++;
            } elseif ($level === 'Medium') {
                $mediumCount++;
            }
            $totalTabSwitches += $tab;

            $rows[] = [
                'attempt' => $a,
                'tab' => $tab,
                'blur' => $blur,
                'copy' => $copy,
                'paste' => $paste,
                'fs' => $fs,
                'risk' => $risk,
                'level' => $level,
            ];
        }

        usort($rows, fn ($x, $y) => ($y['risk'] <=> $x['risk']) ?: ($y['tab'] <=> $x['tab']));

        return view('grading.integrity_log', compact('exams', 'exam', 'rows', 'highCount', 'mediumCount', 'totalTabSwitches'));
    }
}
