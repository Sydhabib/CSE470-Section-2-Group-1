<?php

namespace App\Http\Controllers;

use App\Models\AttendanceSession;
use App\Models\CourseSection;
use App\Models\Room;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

// F36: the host opens a session; the page shows a QR that links to /attend/{token}.
// The token rotates every 30 seconds (signed with a time window), so a photo of the QR sent to a friend stops working.
// Students scan it while logged in; one record per student per session. Entrance mode checks a student's digital ID QR instead.
class AttendanceController extends Controller
{
    public const WINDOW = 30;

    public static function rotatingCode(AttendanceSession $s, ?int $window = null): string
    {
        $window ??= intdiv(time(), self::WINDOW);
        return substr(hash_hmac('sha256', $s->token . '|' . $window, config('app.key')), 0, 10);
    }

    public function index(Request $request): View
    {
        $sessions = AttendanceSession::withCount('records')->with(['section', 'room'])->latest()->limit(20)->get();
        $sections = CourseSection::orderBy('course_code')->get();
        $rooms = Room::orderBy('room_code')->get();
        $myRecords = $request->user()->hasPermission('attendance.run') ? collect() :
            \App\Models\AttendanceRecord::with('session')->where('user_id', $request->user()->id)->latest()->limit(15)->get();
        return view('facilities.attendance', compact('sessions', 'sections', 'rooms', 'myRecords'));
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate(['title' => ['required', 'string', 'max:150'], 'kind' => ['required', 'in:class,entrance'],
            'course_section_id' => ['nullable', 'exists:course_sections,id'], 'room_id' => ['nullable', 'exists:rooms,id'], 'minutes' => ['required', 'integer', 'between:1,240']]);
        $s = AttendanceSession::create(['title' => $v['title'], 'kind' => $v['kind'], 'course_section_id' => $v['course_section_id'] ?? null, 'room_id' => $v['room_id'] ?? null,
            'created_by' => $request->user()->id, 'token' => Str::random(32), 'expires_at' => now()->addMinutes((int) $v['minutes'])]);
        AuditLogger::record('attendance.opened', $s);
        return redirect()->route('attendance.show', $s);
    }

    public function show(AttendanceSession $session): View
    {
        $session->load(['records.user', 'section', 'room']);
        $url = route('attendance.scan', ['token' => $session->token, 'c' => self::rotatingCode($session)]);
        $qr = QrCode::format('svg')->size(260)->margin(1)->generate($url);
        return view('facilities.attendance_show', compact('session', 'qr', 'url'));
    }

    // polled by the projector page every few seconds
    public function live(AttendanceSession $session)
    {
        $url = route('attendance.scan', ['token' => $session->token, 'c' => self::rotatingCode($session)]);
        return response()->json(['qr' => (string) QrCode::format('svg')->size(260)->margin(1)->generate($url), 'url' => $url,
            'count' => $session->records()->count(), 'open' => $session->isOpen(),
            'latest' => $session->records()->with('user')->latest()->limit(8)->get()->map(fn ($r) => $r->user->name . ' ' . $r->created_at->format('H:i:s'))]);
    }

    public function scan(Request $request, string $token): View
    {
        $session = AttendanceSession::where('token', $token)->firstOrFail();
        $c = (string) $request->query('c');
        $now = intdiv(time(), self::WINDOW);
        $valid = hash_equals(self::rotatingCode($session, $now), $c) || hash_equals(self::rotatingCode($session, $now - 1), $c);
        $user = $request->user();
        if (!$session->isOpen()) {
            $status = ['bad', 'This attendance session is closed.'];
        } elseif (!$valid) {
            $status = ['bad', 'This QR code has expired. Scan the code on the screen again.'];
        } elseif ($session->records()->where('user_id', $user->id)->exists()) {
            $status = ['ok', 'You are already marked present.'];
        } else {
            $session->records()->create(['user_id' => $user->id, 'method' => 'qr']);
            AuditLogger::record('attendance.marked', $session, ['user' => $user->id]);
            $status = ['ok', 'Present. Attendance recorded at ' . now()->format('H:i:s') . '.'];
        }
        return view('facilities.attendance_scan', compact('session', 'status'));
    }

    // a student's own digital ID QR (used at entrance gates)
    public function myId(Request $request): View
    {
        $u = $request->user();
        $payload = $u->id . '.' . intdiv(time(), self::WINDOW);
        $sig = substr(hash_hmac('sha256', $payload, config('app.key')), 0, 12);
        $qr = QrCode::format('svg')->size(220)->margin(1)->generate("CSID:{$payload}.{$sig}");
        return view('facilities.my_id', compact('u', 'qr'));
    }

    // entrance guard pastes or scans the ID text; we check the signature and time window
    public function verifyEntrance(Request $request, AttendanceSession $session): RedirectResponse
    {
        $v = $request->validate(['code' => ['required', 'string', 'max:80']]);
        if (!preg_match('/^CSID:(\d+)\.(\d+)\.([0-9a-f]{12})$/', trim($v['code']), $m)) {
            return back()->withErrors(['code' => 'Not a CampusSphere ID code.']);
        }
        [$all, $uid, $win, $sig] = $m;
        $ok = hash_equals(substr(hash_hmac('sha256', "{$uid}.{$win}", config('app.key')), 0, 12), $sig) && abs(intdiv(time(), self::WINDOW) - (int) $win) <= 2;
        if (!$ok) {
            return back()->withErrors(['code' => 'ID code is invalid or expired (screenshots expire after about a minute).']);
        }
        $user = User::find($uid);
        if (!$user || $user->is_suspended) {
            return back()->withErrors(['code' => 'Entry refused: account missing or suspended.']);
        }
        $session->records()->firstOrCreate(['user_id' => $user->id], ['method' => 'id']);
        AuditLogger::record('attendance.entrance', $session, ['user' => $user->id]);
        return back()->with('success', "Entry verified: {$user->name} ({$user->role}, ID status {$user->id_status}).");
    }
}
