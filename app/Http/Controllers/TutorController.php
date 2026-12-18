<?php

namespace App\Http\Controllers;

use App\Models\TutorProfile;
use App\Models\TutorSlot;
use App\Models\TutoringSession;
use App\Services\AuditLogger;
use App\Services\LedgerService;
use App\Services\TrustScoreService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Features 16-20, ported from Ornob's Node/Mongo code (same rules).
class TutorController extends Controller
{
    public const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

    // "a, b ,c" -> ['a','b','c']
    public static function split(?string $v): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $v))));
    }

    // "cse 220" -> "CSE220"
    public static function codes(?string $v): array
    {
        return array_map(fn ($c) => strtoupper(preg_replace('/\s+/', '', $c)), self::split($v));
    }

    // F16 directory + F17 matching: subject tags OR course codes, typed text cleaned the same way, best rated first
    public function index(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $tutors = TutorProfile::with(['user', 'slots'])
            ->when($q !== '', function ($w) use ($q) {
                $code = strtoupper(preg_replace('/\s+/', '', $q));
                $w->where(fn ($x) => $x->where('subjects', 'like', "%{$q}%")->orWhere('course_codes', 'like', "%{$code}%"));
            })
            ->orderByDesc('avg_rating')->orderByDesc('rating_count')->get();
        $mine = TutorProfile::where('user_id', $request->user()->id)->first();
        return view('tutoring.index', compact('tutors', 'q', 'mine'));
    }

    public function show(TutorProfile $tutor): View
    {
        $tutor->load(['user', 'slots']);
        $reviews = $tutor->sessions()->with('student')->whereNotNull('rating')->latest()->limit(10)->get();
        return view('tutoring.show', compact('tutor', 'reviews'));
    }

    public function me(Request $request): View
    {
        $profile = TutorProfile::with('slots')->where('user_id', $request->user()->id)->first();
        return view('tutoring.me', ['profile' => $profile, 'days' => self::DAYS]);
    }

    public function saveProfile(Request $request): RedirectResponse
    {
        $v = $request->validate(['subjects' => ['required', 'string', 'max:255'], 'course_codes' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'], 'session_fee' => ['required', 'integer', 'min:0', 'max:1000']]);
        $subjects = self::split($v['subjects']);
        if (!$subjects) {
            return back()->withErrors(['subjects' => 'Add at least one subject']);
        }
        $profile = TutorProfile::updateOrCreate(['user_id' => $request->user()->id], [
            'subjects' => implode(', ', $subjects), 'course_codes' => implode(', ', self::codes($v['course_codes'] ?? '')),
            'bio' => $v['bio'] ?? null, 'session_fee' => $v['session_fee']]);
        AuditLogger::record('tutor.profile_saved', $profile);
        return back()->with('success', 'Tutor profile saved.');
    }

    public function deleteProfile(Request $request): RedirectResponse
    {
        TutorProfile::where('user_id', $request->user()->id)->delete();
        return redirect()->route('tutors.index')->with('success', 'Tutor profile deleted.');
    }

    // F18: returns an error sentence, or null if the slot is fine (Ornob's "problem" helper)
    public static function slotProblem($slots, array $s, ?int $skipId = null): ?string
    {
        if (!($s['start_time'] < $s['end_time'])) {
            return 'End time must be after start time';
        }
        foreach ($slots as $o) {
            if ($o->id !== $skipId && $o->day === $s['day'] && $s['start_time'] < $o->end_time && $s['end_time'] > $o->start_time) {
                return 'This overlaps another slot on the same day';
            }
        }
        return null;
    }

    public function addSlot(Request $request): RedirectResponse
    {
        $profile = TutorProfile::where('user_id', $request->user()->id)->firstOrFail();
        $v = $request->validate(['day' => ['required', 'in:' . implode(',', self::DAYS)], 'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i']]);
        if ($p = self::slotProblem($profile->slots, $v)) {
            return back()->withErrors(['start_time' => $p]);
        }
        $profile->slots()->create($v);
        return back()->with('success', "Slot {$v['day']} {$v['start_time']}-{$v['end_time']} added.");
    }

    public function updateSlot(Request $request, TutorSlot $slot): RedirectResponse
    {
        abort_unless($slot->profile->user_id === $request->user()->id, 403, 'This is not your profile');
        $v = $request->validate(['day' => ['required', 'in:' . implode(',', self::DAYS)], 'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i']]);
        if ($p = self::slotProblem($slot->profile->slots, $v, $slot->id)) {
            return back()->withErrors(['start_time' => $p]);
        }
        $slot->update($v);
        return back()->with('success', 'Slot updated.');
    }

    public function removeSlot(Request $request, TutorSlot $slot): RedirectResponse
    {
        abort_unless($slot->profile->user_id === $request->user()->id, 403, 'This is not your profile');
        $slot->delete();
        return back()->with('success', 'Slot removed.');
    }

    // ---------- F19 ----------
    public function book(Request $request, TutorProfile $tutor): RedirectResponse
    {
        $v = $request->validate(['slot_id' => ['required', 'integer'], 'date' => ['required', 'date'], 'topic' => ['nullable', 'string', 'max:150']]);
        $slot = $tutor->slots()->find($v['slot_id']);
        if (!$slot) {
            return back()->withErrors(['slot_id' => 'Slot not found']);
        }
        if ($tutor->user_id === $request->user()->id) {
            return back()->withErrors(['slot_id' => 'You cannot book yourself']);
        }
        $start = Carbon::parse($v['date'] . ' ' . $slot->start_time);
        if ($start->lte(now())) {
            return back()->withErrors(['date' => 'Choose a future date']);
        }
        if ($start->format('D') !== $slot->day) {
            return back()->withErrors(['date' => "That date is not a {$slot->day}"]);
        }
        // slot already taken by someone, or I already have a session then?
        $clash = TutoringSession::where('starts_at', $start)->whereIn('status', ['pending', 'confirmed'])
            ->where(fn ($q) => $q->where('tutor_profile_id', $tutor->id)->orWhere('student_id', $request->user()->id))->exists();
        if ($clash) {
            return back()->withErrors(['date' => 'That time is already booked']);
        }
        $fee = (int) $tutor->session_fee;
        if ($fee > 0) {
            $balance = LedgerService::wallet($request->user())->balance();
            if ($balance < $fee) {
                return back()->withErrors(['date' => "You need {$fee} tokens to book this session, you have {$balance}."]);
            }
        }
        $s = TutoringSession::create(['tutor_profile_id' => $tutor->id, 'student_id' => $request->user()->id, 'tutor_slot_id' => $slot->id,
            'starts_at' => $start, 'topic' => $v['topic'] ?? null]);
        AuditLogger::record('tutoring.booked', $s);
        return redirect()->route('tutoring.sessions')->with('success', 'Session requested for ' . $start->format('D d M, H:i') . '. Waiting for the tutor.');
    }

    public function sessions(Request $request): View
    {
        $me = TutorProfile::where('user_id', $request->user()->id)->first();
        $asStudent = TutoringSession::with(['tutor.user'])->where('student_id', $request->user()->id)->orderByDesc('starts_at')->get();
        $asTutor = $me ? TutoringSession::with('student')->where('tutor_profile_id', $me->id)->orderByDesc('starts_at')->get() : collect();
        return view('tutoring.sessions', compact('asStudent', 'asTutor'));
    }

    // one rule table for every status change (from Ornob's sessionController.js)
    public const FLOW = [
        'confirm' => ['from' => ['pending'], 'to' => 'confirmed', 'by' => 'tutor'],
        'decline' => ['from' => ['pending'], 'to' => 'declined', 'by' => 'tutor'],
        'complete' => ['from' => ['confirmed'], 'to' => 'completed', 'by' => 'tutor'],
        'cancel' => ['from' => ['pending', 'confirmed'], 'to' => 'cancelled', 'by' => 'both'],
    ];
public function change(Request $request, TutoringSession $session, string $action): RedirectResponse
    {
        $rule = self::FLOW[$action] ?? abort(404, 'Session or action not found');
        $isTutor = $session->tutor->user_id === $request->user()->id;
        $isStudent = $session->student_id === $request->user()->id;
        if (!($isTutor || ($rule['by'] === 'both' && $isStudent))) {
            abort(403, 'Not allowed');
        }
        if (!in_array($session->status, $rule['from'], true)) {
            return back()->withErrors(['status' => "Cannot {$action} a {$session->status} session"]);
        }
        $session->update(['status' => $rule['to']]);
        $feeError = null; // <-- ADDED
        // a completed paid session moves the fee from student to tutor (F48 ledger)
        if ($rule['to'] === 'completed' && $session->tutor->session_fee > 0) {
            try {
                LedgerService::transfer(LedgerService::wallet($session->student), LedgerService::wallet($session->tutor->user), $session->tutor->session_fee, "Tutoring session #{$session->id}", 'tutoring', $session->id);
            } catch (\InvalidArgumentException $e) {
                $feeError = 'Completed, but the fee could not be paid: ' . $e->getMessage(); // <-- CHANGED
            }
        }
        AuditLogger::record('tutoring.' . $action, $session);
        if ($feeError !== null) { // <-- ADDED (4 lines)
            return back()->with('success', 'Session completed.')->withErrors(['status' => $feeError]);
        }
        return back()->with('success', 'Session ' . $rule['to'] . '.');
    }

    // ---------- F20: only that session's student, only after completed, only once, only 1 to 5 ----------
    public function rate(Request $request, TutoringSession $session): RedirectResponse
    {
        if ($session->student_id !== $request->user()->id) {
            abort(403, 'Only the student can rate');
        }
        if ($session->status !== 'completed') {
            return back()->withErrors(['rating' => 'You can rate only after the session is completed']);
        }
        if ($session->rating) {
            return back()->withErrors(['rating' => 'You already rated this session']);
        }
        $v = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'feedback' => ['nullable', 'string', 'max:255']]);
        $session->update(['rating' => $v['rating'], 'feedback' => $v['feedback'] ?? '']);
        // new average over ALL rated sessions of this tutor
        $tutor = $session->tutor;
        $rated = $tutor->sessions()->whereNotNull('rating');
        $tutor->update(['avg_rating' => round($rated->avg('rating'), 1), 'rating_count' => $rated->count()]);
        TrustScoreService::recompute($tutor->user, 'tutor rated');
        AuditLogger::record('tutoring.rated', $session, ['rating' => $v['rating']]);
        return back()->with('success', 'Thanks for the rating.');
    }
    // F17: dedicated course code matching (normalizes "cse 220" -> "CSE220", supports comma-separated codes)
    public function match(Request $request): View
    {
        $raw = trim((string) $request->input('codes', ''));
        $requested = array_values(array_unique(self::codes($raw)));

        $allTutors = TutorProfile::with(['user', 'slots'])
            ->orderByDesc('avg_rating')
            ->orderByDesc('rating_count')
            ->get();

        $codeCounts = [];
        foreach ($allTutors as $tutor) {
            $normalized = array_unique(array_map(
                fn ($c) => strtoupper(preg_replace('/\s+/', '', $c)),
                $tutor->codeList()
            ));
            foreach ($normalized as $c) {
                if ($c !== '') {
                    $codeCounts[$c] = ($codeCounts[$c] ?? 0) + 1;
                }
            }
        }
        ksort($codeCounts);

        if ($requested !== []) {
            $matches = collect();
            foreach ($allTutors as $tutor) {
                $tutorCodes = array_values(array_unique(array_map(
                    fn ($c) => strtoupper(preg_replace('/\s+/', '', $c)),
                    $tutor->codeList()
                )));
                $exact = array_values(array_intersect($requested, $tutorCodes));
                $partial = [];
                if ($exact === []) {
                    foreach ($requested as $reqCode) {
                        foreach ($tutorCodes as $tc) {
                            if (str_contains($tc, $reqCode) && !in_array($tc, $partial, true)) {
                                $partial[] = $tc;
                            }
                        }
                    }
                }
                $score = count($exact) * 10 + count($partial);
                if ($score > 0) {
                    $matches->push([
                        'tutor' => $tutor,
                        'exact' => $exact,
                        'partial' => $partial,
                        'match_count' => count($exact),
                        'total_requested' => count($requested),
                        'score' => $score,
                    ]);
                }
            }
            $matches = $matches->sort(function ($a, $b) {
                return ($b['score'] <=> $a['score'])
                    ?: ((float) $b['tutor']->avg_rating <=> (float) $a['tutor']->avg_rating)
                    ?: ((int) $b['tutor']->rating_count <=> (int) $a['tutor']->rating_count);
            })->values();
        } else {
            $matches = $allTutors->map(fn ($tutor) => [
                'tutor' => $tutor,
                'exact' => [],
                'partial' => [],
                'match_count' => 0,
                'total_requested' => 0,
                'score' => 0,
            ])->values();
        }

        return view('tutoring.match', compact('raw', 'requested', 'codeCounts', 'matches', 'allTutors'));
    }

    // F20: dedicated ratings, pending reviews, tutor leaderboard & campus feedback log
    public function ratings(Request $request): View
    {
        $uid = (int) $request->user()->id;

        $pendingToRate = TutoringSession::with(['tutor.user'])
            ->where('student_id', $uid)
            ->where('status', 'completed')
            ->whereNull('rating')
            ->orderByDesc('starts_at')
            ->get();

        $tutors = TutorProfile::with(['user', 'slots'])
            ->orderByDesc('avg_rating')
            ->orderByDesc('rating_count')
            ->orderBy('id')
            ->get();

        $reviews = TutoringSession::with(['tutor.user', 'student'])
            ->whereNotNull('rating')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $avgCampus = $reviews->isNotEmpty() ? round((float) $reviews->avg('rating'), 1) : null;
        $ratedTutorCount = $tutors->where('rating_count', '>', 0)->count();

        return view('tutoring.ratings', compact(
            'pendingToRate',
            'tutors',
            'reviews',
            'avgCampus',
            'ratedTutorCount'
        ));
    }
}
