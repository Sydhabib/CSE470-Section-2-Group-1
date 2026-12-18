<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClubProposal;
use App\Models\Notice;
use App\Models\NoticeRead;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SafetyReport;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TrustScoreService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// F51 notices, F52 safety reports, F53 club proposals, F55 audit log
class GovernanceController extends Controller
{
    // ---------- F51 ----------
    public function notices(Request $request): View
    {
        $u = $request->user();
        $notices = Notice::visibleTo($u)->with('author')->withCount('reads')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'important' THEN 1 ELSE 2 END")
            ->latest()
            ->get();
        $read = NoticeRead::where('user_id', $u->id)->pluck('notice_id')->all();
        $departments = User::whereNotNull('department')->where('department', '!=', '')->distinct()->orderBy('department')->pluck('department');
        $sent = $u->hasPermission('notices.publish')
            ? Notice::where('author_id', $u->id)->withCount('reads')->latest()->get()
            : collect();
        return view('governance.notices', compact('notices', 'read', 'departments', 'sent'));
    }

    public function storeNotice(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:3000'],
            'audience_role' => ['nullable', Rule::in((array) config('campussphere.roles', []))],
            'audience_department' => ['nullable', 'string', 'max:60'],
            'priority' => ['required', 'in:normal,important,urgent'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $reach = DB::transaction(function () use ($v, $request) {
            $n = Notice::create(array_merge($v, ['author_id' => $request->user()->id]));
            $count = User::when($n->audience_role, fn ($q) => $q->where('role', $n->audience_role))
                ->when($n->audience_department, fn ($q) => $q->where('department', $n->audience_department))
                ->count();
            AuditLogger::record('notice.published', $n, ['reach' => $count]);
            return $count;
        });

        return back()->with('success', "Notice published to {$reach} user(s).");
    }

    public function readNotice(Request $request, Notice $notice): RedirectResponse
    {
        $u = $request->user();
        abort_unless(
            (int) $notice->author_id === (int) $u->id || Notice::visibleTo($u)->whereKey($notice->id)->exists(),
            403
        );
        try {
            NoticeRead::firstOrCreate(['notice_id' => $notice->id, 'user_id' => $u->id]);
        } catch (UniqueConstraintViolationException) {
            // concurrent duplicate mark-read
        }
        return back();
    }

    // ---------- F52 ----------
    public function safety(Request $request): View
    {
        $u = $request->user();
        $reports = $u->isAdmin()
            ? SafetyReport::with(['reporter', 'reported'])->latest()->get()
            : SafetyReport::with('reported')->where('reporter_id', $u->id)->latest()->get();
        $users = User::where('id', '!=', $u->id)->orderBy('name')->get();
        return view('governance.safety', compact('reports', 'users'));
    }

    public function storeSafety(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'reported_user_id' => ['nullable', 'exists:users,id'],
            'category' => ['required', 'in:harassment,theft,unsafe_facility,misconduct,fraud,other'],
            'location' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:15', 'max:2000'],
        ]);
        if (!empty($v['reported_user_id']) && (int) $v['reported_user_id'] === (int) $request->user()->id) {
            return back()->withInput()->withErrors(['reported_user_id' => 'You cannot report yourself.']);
        }

        $r = DB::transaction(function () use ($v, $request) {
            $report = SafetyReport::create(array_merge($v, [
                'reporter_id' => $request->user()->id,
                'is_anonymous' => $request->boolean('is_anonymous'),
            ]));
            AuditLogger::record('safety.reported', $report, ['anonymous' => $report->is_anonymous]);
            return $report;
        });

        return back()->with('success', 'Report received (#' . $r->id . '). The safety team will review it.');
    }

    public function handleSafety(Request $request, SafetyReport $report): RedirectResponse
    {
        $v = $request->validate([
            'status' => ['required', 'in:investigating,upheld,dismissed'],
            'admin_note' => ['nullable', 'string', 'max:255'],
            'severity' => ['nullable', 'in:low,medium,high'],
        ]);

        $error = null;
        $msg = DB::transaction(function () use ($report, $v, $request, &$error) {
            $locked = SafetyReport::with('reported')->whereKey($report->id)->lockForUpdate()->firstOrFail();
            if (in_array($locked->status, ['upheld', 'dismissed'], true)) {
                $error = ['status' => "Report #{$locked->id} is already finalized ({$locked->status})."];
                return null;
            }
            $previousStatus = $locked->status;
            $locked->update([
                'status' => $v['status'],
                'admin_note' => $v['admin_note'] ?? null,
                'handled_by' => $request->user()->id,
            ]);
            $message = "Report #{$locked->id} marked {$v['status']}.";
            // an upheld report about a person adds a flag (F5) and lowers trust (F4)
            if ($previousStatus !== 'upheld' && $v['status'] === 'upheld' && $locked->reported) {
                $message .= ' ' . AdminUserController::addFlag(
                    $locked->reported,
                    "Safety report #{$locked->id}: {$locked->category}",
                    $v['severity'] ?? 'medium',
                    'safety_report',
                    $request->user()->id
                );
                TrustScoreService::recompute($locked->reported, 'misconduct upheld');
            }
            AuditLogger::record('safety.' . $v['status'], $locked);
            return $message;
        });

        if ($error !== null) {
            return back()->withErrors($error);
        }
        return back()->with('success', $msg);
    }

    // ---------- F53: submitted -> advisor_approved -> approved (room booked) | rejected | revision ----------
    public function clubs(Request $request): View
    {
        $u = $request->user();
        $proposals = ClubProposal::with(['proposer', 'room', 'reviews.reviewer'])
            ->when(!$u->isAdmin() && !$u->hasPermission('clubs.advise'), fn ($q) => $q->where('proposer_id', $u->id))
            ->latest()
            ->get();
        $rooms = Room::where('is_active', true)->orderBy('room_code')->get();
        return view('governance.clubs', compact('proposals', 'rooms'));
    }

    public function storeClub(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'club_name' => ['required', 'string', 'max:100'],
            'event_title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'event_date' => ['required', 'date', 'after:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'expected_attendees' => ['required', 'integer', 'min:1', 'max:100000'],
            'budget' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);
        $v['event_date'] = Carbon::parse($v['event_date'])->toDateString();

        $error = null;
        DB::transaction(function () use ($v, $request, &$error) {
            if (!empty($v['room_id'])) {
                $room = Room::whereKey($v['room_id'])->lockForUpdate()->first();
                if (!$room || !$room->is_active) {
                    $error = ['room_id' => 'Selected room is not available.'];
                    return;
                }
                if ((int) $v['expected_attendees'] > (int) $room->capacity) {
                    $error = ['room_id' => "{$room->room_code} holds {$room->capacity}, you expect {$v['expected_attendees']}."];
                    return;
                }
                if (RoomBooking::findConflict($room->id, $v['event_date'], $v['start_time'], $v['end_time'])) {
                    $error = ['room_id' => "{$room->room_code} is already booked at that time."];
                    return;
                }
            }
            $p = ClubProposal::create(array_merge($v, [
                'proposer_id' => $request->user()->id,
                'status' => 'submitted',
            ]));
            AuditLogger::record('club.proposed', $p);
        });

        if ($error !== null) {
            return back()->withInput()->withErrors($error);
        }
        return back()->with('success', 'Proposal submitted to the club advisor.');
    }

    public function reviewClub(Request $request, ClubProposal $proposal): RedirectResponse
    {
        $u = $request->user();
        if (!$u->isAdmin() && !$u->hasPermission('clubs.advise')) {
            abort(403);
        }

        $v = $request->validate([
            'decision' => ['required', 'in:approve,reject,revision'],
            'comment' => ['nullable', 'string', 'max:255'],
        ]);

        $error = null;
        $msg = DB::transaction(function () use ($proposal, $u, $v, &$error) {
            $locked = ClubProposal::whereKey($proposal->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'submitted' && $u->hasPermission('clubs.advise')) {
                $stage = 'advisor';
                $next = ['approve' => 'advisor_approved', 'reject' => 'rejected', 'revision' => 'revision'][$v['decision']];
            } elseif ($locked->status === 'advisor_approved' && $u->isAdmin()) {
                $stage = 'admin';
                $next = ['approve' => 'approved', 'reject' => 'rejected', 'revision' => 'revision'][$v['decision']];
            } else {
                $error = ['decision' => 'This proposal is not waiting for your review.'];
                return null;
            }

            $message = "Proposal {$next}.";
            if ($next === 'approved' && $locked->room_id) {
                $room = Room::whereKey($locked->room_id)->lockForUpdate()->first();
                if (!$room || !$room->is_active) {
                    $error = ['decision' => 'The requested room is no longer available. Ask for a revision.'];
                    return null;
                }
                if ((int) $locked->expected_attendees > (int) $room->capacity) {
                    $error = ['decision' => "{$room->room_code} holds {$room->capacity}, proposal expects {$locked->expected_attendees}. Ask for a revision."];
                    return null;
                }
                $eventDate = Carbon::parse($locked->event_date)->toDateString();
                $startTime = substr((string) $locked->start_time, 0, 5);
                $endTime = substr((string) $locked->end_time, 0, 5);
                if (RoomBooking::findConflict($room->id, $eventDate, $startTime, $endTime)) {
                    $error = ['decision' => 'The room was booked by someone else meanwhile. Ask for a revision.'];
                    return null;
                }
                $b = RoomBooking::create([
                    'room_id' => $room->id,
                    'booked_by' => $locked->proposer_id,
                    'course_or_event' => $locked->club_name . ': ' . $locked->event_title,
                    'attendee_count' => $locked->expected_attendees,
                    'booking_date' => $eventDate,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'status' => 'confirmed',
                    'notes' => 'Club proposal #' . $locked->id,
                ]);
                $locked->room_booking_id = $b->id;
                $message .= " {$room->room_code} reserved automatically.";
            }

            $locked->status = $next;
            $locked->save();
            $locked->reviews()->create([
                'reviewer_id' => $u->id,
                'stage' => $stage,
                'decision' => $v['decision'],
                'comment' => $v['comment'] ?? null,
            ]);
            AuditLogger::record('club.' . $stage . '_' . $v['decision'], $locked);
            return $message;
        });

        if ($error !== null) {
            return back()->withErrors($error);
        }
        return back()->with('success', $msg);
    }

    public function resubmitClub(Request $request, ClubProposal $proposal): RedirectResponse
    {
        $u = $request->user();
        abort_unless((int) $proposal->proposer_id === (int) $u->id && $proposal->status === 'revision', 403);
        $v = $request->validate(['description' => ['required', 'string', 'min:20', 'max:5000']]);

        $ok = DB::transaction(function () use ($proposal, $u, $v) {
            $locked = ClubProposal::whereKey($proposal->id)->lockForUpdate()->firstOrFail();
            if ((int) $locked->proposer_id !== (int) $u->id || $locked->status !== 'revision') {
                return false;
            }
            $locked->update(['description' => $v['description'], 'status' => 'submitted']);
            AuditLogger::record('club.resubmitted', $locked);
            return true;
        });
        abort_unless($ok, 403);

        return back()->with('success', 'Proposal sent again.');
    }

    // ---------- F55 ----------
    public function audit(Request $request): View
    {
        $rawAction = $request->input('action');
        $action = is_string($rawAction) ? trim($rawAction) : '';
        $escapedAction = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $action);
        $logs = AuditLog::with('actor')
            ->when($action !== '', fn ($q) => $q->whereRaw("action LIKE ? ESCAPE '!'", [$escapedAction . '%']))
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();
        $broken = $request->boolean('verify') ? (AuditLog::firstBrokenId() ?? 0) : null;
        return view('governance.audit', compact('logs', 'broken'));
    }
}